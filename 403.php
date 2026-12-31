<?php
require __DIR__ . '/backend/bootstrap.php';
stop_with(403, 'No access', 'This part of the site is not public.');
