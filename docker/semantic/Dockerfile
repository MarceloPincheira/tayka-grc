FROM python:3.12-slim AS weights
WORKDIR /model
# Revisión fija del modelo multilingüe. No se usa el Hub al arrancar.
RUN python - <<'PY'
import hashlib
import shutil
from urllib.request import urlopen

base = "https://huggingface.co/Xenova/paraphrase-multilingual-MiniLM-L12-v2/resolve/2c4055b12046f11709e9df2c122e59ffbdc2f900/"
for path, checksum in [
    ("onnx/model_quantized.onnx", "66fc00f5f29afcaff34092e1bdd20008ca3918265a82fb9695a551e510cc4ebc"),
    ("tokenizer.json", "b60b6b43406a48bf3638526314f3d232d97058bc93472ff2de930d43686fa441"),
]:
    with urlopen(base + path, timeout=90) as source, open(path.split("/")[-1], "w+b") as dest:
        shutil.copyfileobj(source, dest)
        dest.seek(0)
        if hashlib.file_digest(dest, "sha256").hexdigest() != checksum:
            raise ValueError("La huella del modelo no corresponde a la revisión esperada")
PY

FROM python:3.12-slim
ENV PYTHONDONTWRITEBYTECODE=1 TOKENIZERS_PARALLELISM=false OPENBLAS_NUM_THREADS=1 OMP_NUM_THREADS=1 HF_HUB_OFFLINE=1
WORKDIR /app
RUN python -m pip install --no-cache-dir --only-binary=:all: \
    numpy==2.3.2 onnxruntime==1.22.1 tokenizers==0.21.4 waitress==3.0.2
COPY --from=weights /model /model
COPY semantic.py test_semantic.py ./
USER 65532:65532
CMD ["python", "semantic.py"]
