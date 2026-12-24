<?php
if(!defined('FP_CORE')){http_response_code(404);exit;}
function fpPasswordLengthOK($value){
    return is_string($value)&&strlen($value)>=12&&strlen($value)<=72&&!str_contains($value,chr(0));
}
function fpCanRemoveAccount($account,$pass){
    return $account && strtolower((string)($account['role']??''))==='user' &&
        is_string($pass) && $pass!=='' && password_verify($pass,$account['password']);
}
function fpCanResetPassword($record,$code){
    return $record && !empty($record['valid_now']) && is_string($code) && $code!=='' &&
        hash_equals((string)$record['recovery'],hash('sha256',$code)) &&
        hash_equals((string)$record['secret_version'],hash('sha256',$record['password']));
}
