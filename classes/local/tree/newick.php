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

namespace qtype_unibio\local\tree;

/**
 * Reads trees in Newick format, such as "((Pan,Homo),Gorilla);".
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class newick {
    /** @var int Longest text of a teacher in bytes. */
    private const MAX_LENGTH = 20000;

    /** @var string A sign, a name in quotes, a name without quotes, or a length or comment. */
    private const TOKEN = "/\\G\\s*(?:([(),])|'((?:[^']|'')+)'|([^()\\[\\]':;,]+)|(:[^()\\[\\]':;,]*|\\[[^\\]]*\\]))\\s*/";

    /** @var array[] Children of the groups that are still open; the first entry belongs to the text itself. */
    private array $open = [[]];

    /** @var string What came last: "(", ",", ")" or "name". */
    private string $last = '(';

    /**
     * Read the tree of a teacher. Lengths, comments and names of groups are left out.
     *
     * @param string $text Text.
     * @return node|null Null if the text is not one tree.
     */
    public static function read(string $text): ?node {
        $text = preg_replace('/\s*;\s*$/D', '', $text);
        if (strlen($text) > self::MAX_LENGTH) {
            return null;
        }
        $reader = new self();
        for ($offset = 0; $offset < strlen($text); $offset += strlen($found[0])) {
            if (!preg_match(self::TOKEN, $text, $found, PREG_UNMATCHED_AS_NULL, $offset) || !$reader->accept($found)) {
                return null;
            }
        }
        $closed = count($reader->open) === 1 && count($reader->open[0]) === 1;
        return $closed ? $reader->open[0][0] : null;
    }

    /**
     * Read the tree of a student, which has numbers instead of names. Nothing is an error: groups without an end are closed,
     * and unknown and repeated numbers are left out.
     *
     * @param string $text Text.
     * @param int $count Number of taxa; the numbers start at 1.
     * @return node|null Null if there is no number in it.
     */
    public static function read_numbers(string $text, int $count): ?node {
        $reader = new self();
        $seen = [];
        preg_match_all('/[()]|\d+/', $text, $found);
        foreach ($found[0] as $token) {
            $number = (int)$token;
            if ($token === '(') {
                $reader->open[] = [];
            } else if ($token === ')') {
                $reader->close();
            } else if ($number >= 1 && $number <= $count && !isset($seen[$number])) {
                $seen[$number] = true;
                $reader->add(node::taxon((string)$number));
            }
        }
        while ($reader->close()) {
            continue;
        }
        return node::group($reader->open[0]);
    }

    /**
     * Read a tree of nested lists: {"children": [{"label": "Pan"}, {"label": "Homo"}]}.
     *
     * @param mixed $data Decoded JSON.
     * @return node|null Null if it is not a tree.
     */
    public static function read_nested(mixed $data): ?node {
        $children = is_array($data) ? $data['children'] ?? [] : null;
        if (!is_array($children)) {
            return null;
        }
        if (!$children) {
            return is_string($data['label'] ?? null) ? node::taxon($data['label']) : null;
        }
        $nodes = array_map(self::read_nested(...), $children);
        return in_array(null, $nodes, true) ? null : node::group($nodes);
    }

    /**
     * Take the next token of a teacher's text.
     *
     * @param array $found Match of the pattern.
     * @return bool Whether it can stand here.
     */
    private function accept(array $found): bool {
        [, $sign, $quoted, $plain, $other] = $found;
        if (str_starts_with((string)$other, '[')) {
            // Many programs start with the comment [&R] for a rooted tree.
            return true;
        }
        // A new branch starts after "(" and ","; everything else follows a complete one.
        $starts = in_array($this->last, ['(', ','], true);
        if ($sign === '(') {
            $this->open[] = [];
        } else if ($starts) {
            $name = $quoted === null ? $plain : str_replace("''", "'", $quoted);
            if ($name === null) {
                return false;
            }
            $this->add(node::taxon(trim($name)));
        } else if ($sign === ')') {
            $this->last = $sign;
            return $this->close();
        } else if ($sign === null) {
            // The name of a group or a length. Two names in a row are a missing comma.
            return $this->last === ')' || ($quoted ?? $plain) === null;
        }
        $valid = $sign !== '(' || $starts;
        $this->last = $sign ?? 'name';
        return $valid;
    }

    /**
     * Add a node to the group that was opened last.
     *
     * @param node $node Node.
     */
    private function add(node $node): void {
        $this->open[array_key_last($this->open)][] = $node;
    }

    /**
     * Close the group that was opened last.
     *
     * @return bool Whether there was one.
     */
    private function close(): bool {
        if (count($this->open) === 1) {
            return false;
        }
        $group = node::group(array_pop($this->open));
        if ($group !== null) {
            $this->add($group);
        }
        return true;
    }
}
