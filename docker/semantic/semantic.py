"""Comparación local de frases. La autorización y las referencias pertenecen al GRC."""

import hashlib
import json
import time
from collections import OrderedDict
from threading import Lock

import numpy as np
import onnxruntime as ort
from tokenizers import Tokenizer
from waitress import serve


MAX_BODY = 1_200_000


class SentenceEncoder:
    def __init__(self):
        self.tokenizer = Tokenizer.from_file("/model/tokenizer.json")
        self.tokenizer.enable_truncation(max_length=128)
        self.tokenizer.enable_padding(pad_id=self.tokenizer.token_to_id("<pad>"), pad_token="<pad>")
        options = ort.SessionOptions()
        options.intra_op_num_threads = 2
        options.inter_op_num_threads = 1
        options.log_severity_level = 3
        options.add_session_config_entry("session.intra_op.allow_spinning", "0")
        self.session = ort.InferenceSession(
            "/model/model_quantized.onnx", sess_options=options, providers=["CPUExecutionProvider"]
        )
        self.inputs = {item.name for item in self.session.get_inputs()}

    def __call__(self, texts):
        tokens = self.tokenizer.encode_batch(texts)
        mask = np.array([item.attention_mask for item in tokens], dtype=np.int64)
        feeds = {
            "input_ids": np.array([item.ids for item in tokens], dtype=np.int64),
            "attention_mask": mask,
        }
        if "token_type_ids" in self.inputs:
            feeds["token_type_ids"] = np.array([item.type_ids for item in tokens], dtype=np.int64)
        states = self.session.run(None, feeds)[0]
        # Promedio de tokens válidos. El relleno del lote no modifica la similitud.
        weights = mask[:, :, None].astype(np.float32)
        pooled = (states * weights).sum(axis=1) / weights.sum(axis=1)
        return pooled / np.maximum(np.linalg.norm(pooled, axis=1, keepdims=True), 1e-12)


class Engine:
    def __init__(self, encode, capacity=32_000):
        self.encode = encode
        self.capacity = capacity
        self.cache = OrderedDict()

    def score(self, query, texts):
        deadline = time.monotonic() + 20
        question = self.encode([query])[0]
        keys = [hashlib.sha256(text.encode()).digest() for text in texts]
        vectors = {}
        missing = {}
        for key, text in zip(keys, texts):
            if key in self.cache:
                self.cache.move_to_end(key)
                vectors[key] = self.cache[key]
            else:
                missing[key] = text

        # Agrupar longitudes similares reduce el relleno y limita la memoria del modelo.
        pending = sorted(missing, key=lambda key: len(missing[key]))
        for i in range(0, len(pending), 16):
            if time.monotonic() > deadline:
                raise TimeoutError
            batch = pending[i:i + 16]
            values = self.encode([missing[key] for key in batch])
            for key, vector in zip(batch, values, strict=True):
                vectors[key] = self.cache[key] = vector.copy()
                if len(self.cache) > self.capacity:
                    self.cache.popitem(last=False)

        # Puntuar una vez por texto evita diferencias de redondeo entre filas idénticas.
        scores = np.clip(np.stack(list(vectors.values())) @ question, -1, 1).tolist()
        by_key = dict(zip(vectors, scores, strict=True))
        return [by_key[key] for key in keys]


def valid_text(value, limit):
    return isinstance(value, str) and 0 < len(value) <= limit and bool(value.strip())


class ScoringApp:
    def __init__(self, engine):
        self.engine = engine
        self.lock = Lock()

    def __call__(self, env, start_response):
        def reply(status, body=b"{}"):
            start_response(status, [("Content-Type", "application/json"), ("Cache-Control", "no-store")])
            return [body]

        route = env["REQUEST_METHOD"], env["PATH_INFO"]
        if route == ("GET", "/health"):
            return reply("200 OK", b'{"ready":true}')
        if route != ("POST", "/score"):
            return reply("404 Not Found")
        if env.get("CONTENT_TYPE", "").split(";")[0].lower() != "application/json":
            return reply("415 Unsupported Media Type")
        try:
            length = int(env.get("CONTENT_LENGTH") or 0)
            if length > MAX_BODY:
                return reply("413 Content Too Large")
            if length <= 0:
                return reply("400 Bad Request")
            body = json.loads(env["wsgi.input"].read(length).decode())
            if not isinstance(body, dict) or body.keys() != {"query", "texts"}:
                return reply("400 Bad Request")
            query, texts = body["query"], body["texts"]
            if (not valid_text(query, 100) or not isinstance(texts, list) or not 1 <= len(texts) <= 256
                    or not all(valid_text(text, 1100) for text in texts)):
                return reply("400 Bad Request")
        except (ValueError, RecursionError):
            return reply("400 Bad Request")

        # Un lote de inferencia a la vez. El cliente puede volver a la búsqueda textual.
        if not self.lock.acquire(timeout=0.2):
            return reply("503 Service Unavailable")
        try:
            scores = self.engine.score(query, texts)
            encoded = json.dumps({"scores": scores}, allow_nan=False).encode()
        except Exception:
            # No propagar el texto que pueda acompañar un fallo del modelo.
            return reply("503 Service Unavailable")
        finally:
            self.lock.release()
        return reply("200 OK", encoded)


if __name__ == "__main__":
    serve(ScoringApp(Engine(SentenceEncoder())), host="0.0.0.0", port=8081,
          threads=4, connection_limit=32, channel_timeout=25, cleanup_interval=5,
          max_request_body_size=MAX_BODY, inbuf_overflow=MAX_BODY + 1, max_request_header_size=8192)
