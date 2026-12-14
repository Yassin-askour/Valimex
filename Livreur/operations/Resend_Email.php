<?php
require __DIR__ . '/../Config/config.php';

// Courier registration creates an active courier directly. This legacy URL must
// never activate or resend verification for an account from the staff table.
header('Location: ../Verify_Email', true, 303);
exit;
