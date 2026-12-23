<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace qtype_unibio\local\image;

/**
 * An image as it is shown in one attempt.
 *
 * It is drawn anew for each request and stored nowhere, because it can contain the name of a user.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class shown_image {
    /** @var int Seconds to wait until another image of the same user is drawn. */
    private const TIMEOUT = 30;

    /** @var bool Whether the current request asks for an image, not only whether it may be seen. */
    private static bool $requested = false;

    /** @var tilt|null Tilt. */
    public readonly ?tilt $tilt;

    /**
     * Create an image.
     *
     * @param \question_attempt $qa Attempt.
     * @param layer $layer Layer.
     * @param source $source Uploaded image.
     */
    private function __construct(
        /** @var \question_attempt Attempt. */
        private readonly \question_attempt $qa,
        /** @var layer Layer. */
        private readonly layer $layer,
        /** @var source Uploaded image. */
        private readonly source $source,
    ) {
        $seed = "unibio_image {$qa->get_usage_id()} {$qa->get_slot()} {$layer->number}";
        $tilted = $qa->get_question(false)->obfuscateimage;
        $this->tilt = $tilted ? new tilt($seed, $source->width, $source->height) : null;
    }

    /**
     * An image of an attempt.
     *
     * @param \question_attempt $qa Attempt.
     * @param layer $layer Layer.
     * @return self|null Null if the file is missing.
     */
    public static function of(\question_attempt $qa, layer $layer): ?self {
        $file = image_files::stored_file($qa->get_question(false), $layer);
        $source = $file ? source::read($file) : null;
        return $source === null ? null : new self($qa, $layer, $source);
    }

    /**
     * Numbers the script of the question needs to convert positions, see {@see tilt::frame()}.
     *
     * @return string|null Null if the image is shown as it was uploaded.
     */
    public function frame(): ?string {
        return $this->tilt === null ? null : implode(' ', array_map(
            static fn(float $number): string => (string)round($number, 6),
            $this->tilt->frame()
        ));
    }

    /**
     * Text of the watermark for the current user.
     *
     * @return string
     */
    public function mark(): string {
        $code = attempt_code::make((int)$this->qa->get_usage_id(), (int)$this->qa->get_slot());
        // Somebody who is logged in as another user leaves the own name.
        return watermark::text($this->qa->get_question(false)->watermark, $code, \core\session\manager::get_realuser());
    }

    /**
     * Draw the image for the current user.
     *
     * Large images take the server a moment, and nothing is stored that could be sent again. So only one image is drawn at a time
     * for each user, and nobody can keep the server busy with many requests at once.
     *
     * @return string Content of the file.
     * @throws \moodle_exception If other images of the user take too long.
     */
    public function paint(): string {
        global $USER;
        $factory = \core\lock\lock_config::get_lock_factory('qtype_unibio');
        $lock = $factory->get_lock("paint_{$USER->id}", self::TIMEOUT);
        if (!$lock) {
            throw new \moodle_exception('locktimeout');
        }
        try {
            return painter::paint($this->source, $this->tilt, $this->mark());
        } finally {
            $lock->release();
        }
    }

    /**
     * Note that the current request asks for an image.
     *
     * The activity decides whether the user may see it and would then send the uploaded file. So the question sends the image
     * itself as soon as the activity asks it for its consent, which is the last check.
     */
    public static function request(): void {
        self::$requested = true;
    }

    /**
     * Send an image the user may see, if the current request asks for one. This ends the request.
     *
     * @param \question_attempt $qa Attempt.
     * @param layer $layer Layer.
     */
    public static function send_if_requested(\question_attempt $qa, layer $layer): void {
        if (!self::$requested) {
            return;
        }
        self::$requested = false;
        self::of($qa, $layer)?->send();
        send_file_not_found();
    }

    /**
     * Send the image. This ends the request.
     */
    private function send(): never {
        // Drawing takes a moment, during which other requests of the user should not wait.
        \core\session\manager::write_close();
        $etag = '"' . sha1(implode('|', [$this->source->file->get_contenthash(), $this->frame(), $this->mark()])) . '"';
        header('Cache-Control: private, no-cache, no-transform');
        header('Expires: ' . gmdate('D, d M Y H:i:s', 0) . ' GMT');
        header('Pragma: ');
        header('Etag: ' . $etag);
        if (trim($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            header('HTTP/1.1 304 Not Modified');
            die;
        }
        $content = $this->paint();
        $type = $this->source->type === source::JPEG ? source::JPEG : 'image/png';
        header('Content-Type: ' . $type);
        header('Content-Disposition: inline; filename="' . $this->layer->public_filename() . '"');
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . strlen($content));
        echo $content;
        die;
    }
}
