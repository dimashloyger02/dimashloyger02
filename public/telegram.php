<?php
file_put_contents(__DIR__ . '/probe.txt', date('H:i:s') . "\n", FILE_APPEND);
Bot::serveFromYhub();