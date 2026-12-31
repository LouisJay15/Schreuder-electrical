<?php
// php tests/leak.php  Checks the leaked-password reader without needing the network.
require dirname(__DIR__) . '/backend/includes/input.php';
$list = "0018A45C4D1DEF81644B54AB7F969B88D65:10\r\n00D4F6E8FA6EECAD2A3AA415EEC418D38EC:0\r\nFFF983A91443AE72BD98E59ADAB93B31974:2";
$ok = leak_list_contains($list, '0018A45C4D1DEF81644B54AB7F969B88D65') && leak_list_contains($list, 'FFF983A91443AE72BD98E59ADAB93B31974')
    && !leak_list_contains($list, '00D4F6E8FA6EECAD2A3AA415EEC418D38EC') && !leak_list_contains($list, 'AAA983A91443AE72BD98E59ADAB93B31974');
echo $ok ? "ok\n" : "FAILED\n";
exit($ok ? 0 : 1);
