<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Test email</title>
</head>
<body>
    <h1>Test email</h1>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    <p>Send a test email to the configured test recipient.</p>
    <form method="POST" action="{{ route('admin.test-email.send') }}">
        @csrf
        <button type="submit">Send test email</button>
    </form>
</body>
</html>
