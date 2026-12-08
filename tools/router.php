<?php
/**
 * Router untuk server bawaan PHP (php -S) agar permalink cantik WordPress jalan.
 *
 * Pemakaian (dari folder WordPress):
 *   php -S localhost:8080 path/ke/tools/router.php
 */

$path = parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
$file = $_SERVER['DOCUMENT_ROOT'] . $path;

if ( '/' !== $path && is_file( $file ) ) {
	return false; // Berkas statis (CSS, JS, gambar) dilayani langsung.
}
if ( is_dir( $file ) && is_file( rtrim( $file, '/' ) . '/index.php' ) ) {
	$_SERVER['SCRIPT_NAME'] = rtrim( $path, '/' ) . '/index.php';
	require rtrim( $file, '/' ) . '/index.php';
	return;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
