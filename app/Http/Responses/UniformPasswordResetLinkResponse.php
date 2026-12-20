<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Returns the same generic message whether or not the email address exists.
 */
class UniformPasswordResetLinkResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    private const MESSAGE = 'Jika alamat email terdaftar, tautan pengaturan ulang kata sandi telah dikirim.';

    public function __construct(string $status = '')
    {
        // The broker status is deliberately ignored to prevent account enumeration.
    }

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['message' => self::MESSAGE], Response::HTTP_OK);
        }

        return back()->with('status', self::MESSAGE);
    }
}
