<?php

namespace Blueraiz\Installer\Http\Controllers;

use Illuminate\Http\Response as IlluminateResponse;

class ImageCacheController
{
    /**
     * Cache template
     *
     * @var string
     */
    protected $template;

    /**
     * Local logo served for every cached image request.
     *
     * The upstream project fetched its logo from a remote server here, sending the admin's name and
     * email in the request headers. Blueraiz serves its own logo from disk instead.
     *
     * @var string
     */
    const BLUERAIZ_LOGO = __DIR__.'/../../Resources/assets/images/blueraiz-logo.svg';

    /**
     * Get HTTP response of template applied image file
     *
     * @param  string  $filename
     * @return IlluminateResponse
     */
    public function getImage($filename)
    {
        $content = is_file(self::BLUERAIZ_LOGO) ? (string) file_get_contents(self::BLUERAIZ_LOGO) : '';

        return $this->buildResponse($content);
    }

    /**
     * Builds HTTP response from given image data
     *
     * @param  string  $content
     * @return Illuminate\Http\Response
     */
    protected function buildResponse($content)
    {
        /**
         * Define mime type
         */
        $mime = finfo_buffer(finfo_open(FILEINFO_MIME_TYPE), $content);

        /**
         * Respond with 304 not modified if browser has the image cached
         */
        $eTag = hash('sha256', $content);

        $notModified = isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] == $eTag;

        $content = $notModified ? null : $content;

        $statusCode = $notModified ? 304 : 200;

        /**
         * Return http response
         */
        return new IlluminateResponse($content, $statusCode, [
            'Content-Type' => $mime,
            'Cache-Control' => 'max-age=10080, public',
            'Content-Length' => strlen($content),
            'Etag' => $eTag,
        ]);
    }
}
