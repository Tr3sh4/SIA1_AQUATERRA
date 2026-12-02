<?php
// Legacy route kept for backwards compatibility. We now use email-based 2FA.
session_start();
header('Location: verify-2fa.php');
exit;

