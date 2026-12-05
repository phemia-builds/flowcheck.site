<?php

// Hostinger serves the repository root; hand every request to Laravel's
// real front controller in public/. Error display is controlled by APP_DEBUG.
require __DIR__.'/public/index.php';
