<?php

/**
 * Default configuration for the FileImport plugin
 */

$conf['maxfilesize'] = 1024 * 1024 * 1024; // 1 GB
$conf['batchsize']   = 25;
$conf['extensions']  = 'txt,md,pdf,jpg,jpeg,png,gif,docx,xlsx';

$conf['media_link_syntax'] = '<wrap de>{{...}}</wrap>';