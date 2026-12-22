<!doctype html>
<html lang="es">
<meta charset="utf-8">
<title>Certificado de capacitación {{ $id }}</title>
<style>
body { color: #102f3c; font: 1.2rem/1.6 system-ui,sans-serif; margin: 5vw; text-align:center }
main { border: 2px solid #08796b; padding: 4rem 2rem }
h1 { font-size: 2.2rem; letter-spacing: -.04em }
strong { display:block; font-size: 1.65rem; margin:1rem }
@page { size: landscape }
</style>
<main>
<p>{{ $company }}</p>
<h1>Certificado de capacitación</h1>
<p>Se acredita que <strong>{{ $participant }}</strong> cumplió los requisitos de la campaña <strong>{{ $campaign }}</strong></p>
<p>Fecha de aprobación <time>{{ $date }}</time></p>
<small>Tayka GRC · Asignación {{ $id }}</small>
</main>
</html>
