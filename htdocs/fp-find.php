<?php
require_once __DIR__.'/config.php';
header('Content-Type: application/json');header('Cache-Control: no-store');
if(!fpMe()){http_response_code(401);exit;}
echo json_encode(fpRows('SELECT DISTINCT name,muscle FROM exercise_library ORDER BY name'),JSON_INVALID_UTF8_SUBSTITUTE);
