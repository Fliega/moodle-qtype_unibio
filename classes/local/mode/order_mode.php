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

namespace qtype_unibio\local\mode;

/**
 * A mode in which students order results that only the server knows, see {@see \qtype_unibio\local\order_desk}.
 *
 * The server records what was ordered. The question adds this record to every clean answer as {@see order_mode::ORDERS},
 * so a browser that leaves something out changes nothing.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface order_mode extends image_mode {
    /** @var string Entry of an answer with the ids of what was ordered. It never comes from the browser. */
    public const ORDERS = 'orders';

    /**
     * Results as plain text, by the ids students order them with.
     *
     * @param array $definition Definition.
     * @return array<string, string>
     */
    public function results(array $definition): array;
}
