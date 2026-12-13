@use('App\Helpers\UploadHelper')
@php
    $postMax = UploadHelper::maxPostLabel();
    $uploadMax = UploadHelper::maxFileLabel();
    $backLink = url()->previous() !== url()->current() ? url()->previous() : url('/');
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Upload too large - {{ config('app.name', 'Laravel') }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background: #f1f5f9;
            color: #1e293b;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
        }

        .card {
            width: 100%;
            max-width: 560px;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .08);
            padding: 40px 36px;
        }

        .icon {
            width: 64px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #fef3c7;
            color: #b45309;
            font-size: 30px;
            margin-bottom: 22px;
        }

        h1 {
            margin: 0 0 10px;
            font-size: 1.5rem;
            letter-spacing: -.01em;
        }

        p {
            margin: 0 0 16px;
            color: #475569;
        }

        .limits {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin: 22px 0;
        }

        .limit {
            flex: 1 1 180px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 16px;
        }

        .limit span {
            display: block;
            font-size: .75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #64748b;
            margin-bottom: 4px;
        }

        .limit strong {
            font-size: 1.05rem;
        }

        ul {
            margin: 0 0 24px;
            padding-left: 20px;
            color: #475569;
        }

        li {
            margin-bottom: 8px;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 600;
            font-size: .95rem;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background .15s ease;
        }

        .btn-primary {
            background: #2563eb;
            color: #fff;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        .btn-secondary {
            background: #fff;
            color: #334155;
            border-color: #cbd5e1;
        }

        .btn-secondary:hover {
            background: #f1f5f9;
        }

        .code {
            margin-top: 26px;
            font-size: .8rem;
            color: #94a3b8;
        }
    </style>
</head>

<body>
    <div class="card">
        <div class="icon" aria-hidden="true">&#8679;</div>

        <h1>That upload was too large</h1>

        <p>
            The file or files you tried to send were bigger than this server accepts in a single
            submission, so the request was rejected before anything was saved.
        </p>

        <div class="limits">
            <div class="limit">
                <span>Per file</span>
                <strong>{{ $uploadMax }}</strong>
            </div>
            <div class="limit">
                <span>Whole form, all files combined</span>
                <strong>{{ $postMax }}</strong>
            </div>
        </div>

        <ul>
            <li>Upload fewer files at a time, or compress and ZIP them.</li>
            <li>Remove large images pasted into the Content field &mdash; they count toward the total.</li>
            <li>Ask a developer to raise <code>upload_max_filesize</code> and <code>post_max_size</code> if you need more room.</li>
        </ul>

        <div class="actions">
            <a class="btn btn-primary" href="{{ $backLink }}">Go back and try again</a>
            <a class="btn btn-secondary" href="{{ url('/') }}">Go to the homepage</a>
        </div>

        <div class="code">Error 413 &middot; Payload Too Large</div>
    </div>
</body>

</html>
