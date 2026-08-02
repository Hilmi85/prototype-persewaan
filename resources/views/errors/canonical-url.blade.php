<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alamat Website Tidak Sesuai | Quin Salon</title>
    <style>
        :root {
            color-scheme: light;
            font-family: Arial, sans-serif;
            background: #f4f7f5;
            color: #17332e;
        }

        body {
            min-height: 100vh;
            margin: 0;
            display: grid;
            place-items: center;
            padding: 24px;
            box-sizing: border-box;
        }

        main {
            width: min(560px, 100%);
            padding: 36px;
            border: 1px solid #d8e4df;
            border-radius: 24px;
            background: #fff;
            box-shadow: 0 20px 60px rgba(20, 72, 61, .12);
            text-align: center;
        }

        .code {
            display: inline-block;
            margin-bottom: 12px;
            padding: 7px 12px;
            border-radius: 999px;
            background: #edf6f2;
            color: #1d5b4f;
            font-weight: 700;
        }

        h1 {
            margin: 0 0 14px;
            font-size: clamp(1.7rem, 5vw, 2.3rem);
        }

        p {
            margin: 0 auto 24px;
            max-width: 45ch;
            color: #657a75;
            line-height: 1.65;
        }

        a {
            display: inline-block;
            padding: 13px 22px;
            border-radius: 999px;
            background: #1d5b4f;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
        }
    </style>
</head>
<body>
    <main>
        <span class="code">Alamat berbeda</span>
        <h1>Buka kembali website resmi</h1>
        <p>{{ $message }}</p>
        <a href="{{ $canonicalUrl }}">Buka Quin Salon</a>
    </main>
</body>
</html>
