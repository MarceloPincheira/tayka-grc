"""Ejecutar con python -m unittest -v dentro de la imagen sin red."""

import io
import json
import unittest
from contextlib import redirect_stderr, redirect_stdout
from http.client import HTTPConnection
from threading import Thread
from unittest.mock import Mock, patch
from wsgiref.simple_server import make_server

import numpy as np

from semantic import Engine, ScoringApp, SentenceEncoder


PAIRS = [
    ("Cómo restaurar las operaciones después de un desastre",
     "Recuperación de los servicios tras una catástrofe"),
    ("Evitar que entren personas sin autorización",
     "Prevención de accesos no autorizados"),
    ("Qué hacer si alguien roba mi portátil",
     "Procedimiento en caso de hurto del ordenador portátil"),
]


class SemanticTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.encode = SentenceEncoder()
        cls.app = ScoringApp(Engine(cls.encode))

    def test_local_paraphrases(self):
        titles = [title for _, title in PAIRS]
        for index, (query, _) in enumerate(PAIRS):
            with self.subTest(index=index):
                scores = self.app.engine.score(query, titles)
                self.assertEqual(len(scores), len(titles))
                self.assertTrue(all(-1 <= number <= 1 for number in scores))
                self.assertGreater(scores[index], 0.55)
                for other, score in enumerate(scores):
                    if index != other:
                        self.assertGreater(scores[index], score + 0.10)

    def test_only_candidate_vectors_are_cached_and_evicted(self):
        spy = Mock(wraps=self.encode)
        engine = Engine(spy, capacity=2)
        query = "Altas de usuarios"
        first = engine.score(query, ["Alta", "Baja", "Alta"])
        self.assertEqual(first[0], first[2])
        engine.score(query, ["Alta"])
        engine.score(query, ["Traslado"])
        engine.score(query, ["Baja", "Alta"])
        encoded = [text for call in spy.call_args_list for text in call.args[0]]
        self.assertEqual(encoded.count(query), 4)
        self.assertEqual(encoded.count("Alta"), 1)
        self.assertEqual(encoded.count("Baja"), 2)
        self.assertEqual(len(engine.cache), 2)
        self.assertTrue(all(isinstance(key, bytes) and len(key) == 32 for key in engine.cache))

    def test_scores_distinct_candidates_once_and_restores_input_order(self):
        vectors = {"consulta": [1, 0], "otro": [0, 1], "coincide": [1, 0]}
        engine = Engine(lambda texts: np.array([vectors[text] for text in texts], dtype=np.float32))
        engine.score("consulta", ["otro"])
        with patch("semantic.np.stack", wraps=np.stack) as stack:
            scores = engine.score("consulta", ["coincide", "otro", "coincide", "otro"])
        self.assertEqual(scores, [1, 0, 1, 0])
        self.assertEqual(len(stack.call_args.args[0]), 2)

    def request(self, payload, path="/score"):
        data = json.dumps(payload).encode() if not isinstance(payload, bytes) else payload
        status = []
        result = self.app({
            "PATH_INFO": path, "REQUEST_METHOD": "POST", "CONTENT_TYPE": "application/json",
            "CONTENT_LENGTH": str(len(data)), "wsgi.input": io.BytesIO(data)
        }, lambda code, headers: status.append(int(code.split()[0])))
        return status[0], b"".join(result)

    def test_rejects_malformed_inputs_without_echoing_text(self):
        body = {"query": "consulta sintética", "texts": ["un título"]}
        output = io.StringIO()
        with redirect_stdout(output), redirect_stderr(output):
            for data in (None, b"{", [], {**body, "query": " "}, {**body, "query": "q" * 101},
                         {**body, "texts": [1]}, {**body, "texts": [" "]}, {**body, "texts": []},
                         {**body, "texts": ["t"] * 257}, {**body, "texts": ["a" * 1101]}):
                code, reply = self.request(data)
                self.assertEqual(code, 400)
                self.assertNotIn(b"consulta", reply)
            self.assertEqual(self.request(b"x" * 1200001)[0], 413)
            self.assertEqual(self.request(body, "/missing")[0], 404)
        self.assertEqual(output.getvalue(), "")

    def test_busy_or_failed_inference(self):
        body = {"query": "tema", "texts": ["prueba"]}
        with self.app.lock:
            self.assertEqual(self.request(body)[0], 503)
        broken = Mock()
        broken.score.side_effect = RuntimeError("texto privado")
        self.app = ScoringApp(broken)
        code, reply = self.request(body)
        self.assertEqual(code, 503)
        self.assertNotIn(b"privado", reply)

    def test_http_contract(self):
        with make_server("127.0.0.1", 0, self.app) as server:
            worker = Thread(target=server.serve_forever, daemon=True)
            worker.start()
            client = HTTPConnection("127.0.0.1", server.server_port, timeout=10)
            try:
                client.request("GET", "/health")
                health = client.getresponse()
                self.assertEqual(health.status, 200)
                health.read()
                payload = {"query": "Accesos", "texts": ["Accesos", "Clasificación de activos"]}
                client.request("POST", "/score", json.dumps(payload), {"Content-Type": "application/json"})
                response = client.getresponse()
                self.assertEqual(response.status, 200)
                body = json.loads(response.read())
                self.assertEqual(set(body), {"scores"})
                self.assertEqual(len(body["scores"]), 2)
                self.assertGreater(body["scores"][0], 0.98)
            finally:
                client.close()
                server.shutdown()
                worker.join()
