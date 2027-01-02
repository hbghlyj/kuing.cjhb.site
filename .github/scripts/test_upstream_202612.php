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

if(extension_loaded('gd') && function_exists('exif_read_data')) {
	function dmkdir($path) {
		return is_dir($path);
	}
	$dir = sys_get_temp_dir().'/crop-'.bin2hex(random_bytes(6)).'/';
	mkdir($dir);
	$_G['setting']['attachdir'] = $dir;
	$image->extension['gd'] = true;
	$image->param = ['imagelib' => 0, 'thumbquality' => 95];
	try {
		$src = imagecreatetruecolor(120, 80);
		imagefilledrectangle($src, 0, 40, 59, 79, 0xff0000);
		imagejpeg($src, $dir.'phone.jpg', 100);
		$jpeg = file_get_contents($dir.'phone.jpg');
		// EXIF orientation 6 moves the red bottom-left quadrant to the top left.
		$exif = "Exif\0\0II".pack('vVvvvVV', 42, 8, 1, 0x112, 3, 1, 6).pack('V', 0);
		file_put_contents($dir.'phone.jpg', substr($jpeg, 0, 2)."\xff\xe1".pack('n', strlen($exif)+2).$exif.substr($jpeg, 2));
		foreach(['phone.jpg', 'preview.jpg'] as $file) {
			if($file === 'preview.jpg') {
				check_port($image->Thumb($dir.'phone.jpg', $file, 40, 60), 'Preview failed');
			}
			$image->Cropper($dir.$file, 'crop.jpg', 12, 12, 3, 4);
			$crop = imagecreatefromjpeg($dir.'crop.jpg');
			check_port((imagecolorat($crop, 6, 6) >> 16) > 220, 'Wrong crop orientation: '.$file);
		}
	} finally {
		foreach(glob($dir.'*.jpg') as $file) {
			unlink($file);
		}
		rmdir($dir);
	}
}

echo "December upstream template and thumbnail regressions passed\n";
