<!doctype html>
<html lang="en">
<body style="margin:0;background:#F7F8F3;font-family:Arial,sans-serif;color:#18231B;">
    <div style="max-width:600px;margin:32px auto;background:#FFFFFF;border:1px solid #DCE4D9;border-radius:12px;padding:32px;">
        <p style="margin:0 0 8px;color:#064710;font-size:12px;font-weight:bold;text-transform:uppercase;letter-spacing:.12em;">Vibely Workspace</p>
        <h1 style="margin:0;font-size:24px;">You have been invited</h1>
        <p style="margin:16px 0;line-height:1.6;">
            <strong>{{ $inviterName }}</strong> invited you to join <strong>{{ $workspaceName }}</strong> as a {{ $role }}.
        </p>
        <div style="margin-top:24px;">
            <a href="{{ $acceptUrl }}" style="display:inline-block;background:#064710;color:#FFFFFF;text-decoration:none;padding:12px 18px;border-radius:8px;font-weight:bold;">Accept invitation</a>
            <a href="{{ $rejectUrl }}" style="display:inline-block;margin-left:8px;color:#66736A;text-decoration:none;padding:12px 18px;">Decline</a>
        </div>
    </div>
</body>
</html>
