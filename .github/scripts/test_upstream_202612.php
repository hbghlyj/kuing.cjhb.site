<?php
define('IN_DISCUZ', true);
require 'source/function/function_path.php';
require 'source/function/function_admincp.php';
require 'source/class/class_image.php';

function check_port($condition, $message) {
	if(!$condition) throw new RuntimeException($message);
}

check_port(istpldir('default') && istpldir('./template/default'), 'Valid template directory rejected');
foreach(['', '../source', 'default/../../source', 'default/', "default\0"] as $dir) {
	check_port(!istpldir($dir), 'Invalid template directory accepted');
}
check_port(stylevar_name_is_reserved('verhash') && stylevar_name_is_reserved('FormHash'), 'Reserved style variable accepted');
check_port(!stylevar_name_is_reserved('menubgcolor'), 'Ordinary style variable rejected');

$image = (new ReflectionClass(image::class))->newInstanceWithoutConstructor();
$image->param = ['thumbwidth' => 100, 'thumbheight' => 100];
$image->imginfo = ['width' => 100, 'height' => 301];
check_port($image->sizevalue(1) === [0, 100, 100, 100], 'Portrait crop is not centered');
$image->imginfo = ['width' => 301, 'height' => 100];
check_port($image->sizevalue(1) === [100, 0, 100, 100], 'Landscape crop is not centered');

if(extension_loaded('gd')) {
	$expected = [1 => [0, 1, 2, 3, 4, 5], 2 => [2, 1, 0, 5, 4, 3], 3 => [5, 4, 3, 2, 1, 0], 4 => [3, 4, 5, 0, 1, 2], 5 => [0, 3, 1, 4, 2, 5], 6 => [3, 0, 4, 1, 5, 2], 7 => [5, 2, 4, 1, 3, 0], 8 => [2, 5, 1, 4, 0, 3]];
	foreach($expected as $orientation => $pixels) {
		$src = imagecreatetruecolor(3, 2);
		for($i = 0; $i < 6; $i++) {
			imagesetpixel($src, $i % 3, intdiv($i, 3), $i);
		}
		$image->imginfo['orientation'] = $orientation;
		$dst = $image->fixOrientation($src);
		$actual = [];
		for($y = 0; $y < imagesy($dst); $y++) {
			for($x = 0; $x < imagesx($dst); $x++) {
				$actual[] = imagecolorat($dst, $x, $y);
			}
		}
		check_port($actual === $pixels, 'Wrong orientation '.$orientation);
	}
	$image->imginfo['mime'] = 'image/png';
	$src = imagecreatetruecolor(16, 16);
	imagealphablending($src, false);
	imagefill($src, 0, 0, imagecolorallocatealpha($src, 255, 0, 0, 80));
	$dst = imagecreatetruecolor(2, 2);
	imagealphablending($dst, false);
	check_port($image->resampleImage($dst, $src, 0, 0, 16, 16, 2, 2), 'Thumbnail resampling failed');
	check_port((imagecolorat($dst, 0, 0) >> 24) === 80, 'PNG transparency was lost');
}

echo "December upstream template and thumbnail regressions passed\n";
