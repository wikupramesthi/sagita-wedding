<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login Google</title>
</head>
<body>
    <p>{{ $success ? 'Login berhasil. Anda akan diarahkan kembali.' : $message }}</p>
    <script>
        (() => {
            const result = {
                type: 'sagita-google-login',
                success: @json($success),
                message: @json($message),
                redirect: @json($redirect)
            };

            if (window.opener && !window.opener.closed) {
                window.opener.postMessage(result, '*');
                window.close();
            } else if (result.success) {
                window.location.assign(result.redirect);
            } else {
                window.location.assign(@json(route('login')));
            }
        })();
    </script>
</body>
</html>
