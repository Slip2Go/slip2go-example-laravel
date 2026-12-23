<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;
use function Slip2Go\{buildRequest, check, preview, sendLive, settings, simulate};
use const Slip2Go\MAX_IMAGE_BYTES;

final class PlaygroundController
{
    public function settings(): JsonResponse
    {
        try {
            return response()->json(settings(config('slip2go')));
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }

    public function run(Request $request): JsonResponse
    {
        try {
            check(str_starts_with($request->header('Content-Type', ''), 'multipart/form-data;'),
                'ข้อมูลคำขอไม่ถูกต้อง');
            check((int) $request->header('Content-Length') <= 8 * 1024 * 1024, 'ข้อมูลใหญ่เกิน 8 MB');
            $form = $request->post();
            $file = $request->file('file');
            if ($file !== null) {
                check(!is_array($file) && $file->isValid() && $file->getSize() <= MAX_IMAGE_BYTES,
                    'อัปโหลดรูป PNG หรือ JPEG ขนาดไม่เกิน 5 MB ตรวจค่า upload_max_filesize ใน php.ini');
            }
            $spec = buildRequest($form, $file?->get());
            $start = microtime(true);
            $test = $spec['mode'] === 'test';
            $result = $test ? simulate($spec, $form) : sendLive($spec, $form, config('slip2go'));
            $delay = ($test ? random_int(1000, 2800) : 1000) - (microtime(true) - $start) * 1000;
            if ($delay > 0) {
                usleep((int) ($delay * 1000));
            }
            return response()->json(['mode' => $spec['mode'], 'request' => preview($spec)] + $result);
        } catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        } catch (RuntimeException) {
            return response()->json(['error' => 'เชื่อมต่อไม่ได้ กรุณาตรวจสอบประวัติก่อนส่งซ้ำ'], 502);
        }
    }
}
