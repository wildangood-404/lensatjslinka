<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pratinjau DOCX</title>
    <style>body{margin:0;padding:24px;background:#f8fafc;color:#0f172a;font:16px/1.7 Arial,sans-serif}.document{max-width:820px;margin:auto;padding:40px;background:#fff;box-shadow:0 1px 5px #0002;white-space:pre-wrap;overflow-wrap:anywhere}</style>
</head>
<body>
    <article class="document">
        @forelse($paragraphs as $paragraph)
            <p>{{ $paragraph }}</p>
        @empty
            <p>Dokumen tidak memiliki teks yang dapat ditampilkan. Unduh file untuk melihat isinya.</p>
        @endforelse
    </article>
</body>
</html>
