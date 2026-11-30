<?php

require __DIR__ . '/../vendor/codeigniter4/framework/system/Test/bootstrap.php';

// Preload CI4's ArrayHandler/BaseHandler before tests run so PHP 8.6's
// SessionHandlerInterface::create_sid() compatibility warning in vendor does
// not abort the first test that mocks the session.
set_error_handler(static fn (): bool => true);
class_exists(\CodeIgniter\Session\Handlers\ArrayHandler::class);
restore_error_handler();
