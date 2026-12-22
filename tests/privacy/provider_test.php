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

namespace qtype_unibio\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

#[\PHPUnit\Framework\Attributes\CoversClass(\qtype_unibio\privacy\provider::class)]
/**
 * Tests of the privacy information.
 *
 * @package    qtype_unibio
 * @copyright  2026 Fliega {@link https://github.com/Fliega}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \qtype_unibio\privacy\provider
 */
final class provider_test extends provider_testcase {
    public function test_preferences_are_described_and_exported(): void {
        $this->resetAfterTest();
        $collection = provider::get_metadata(new collection('qtype_unibio'));
        $this->assertCount(7, $collection->get_collection());

        $user = $this->getDataGenerator()->create_user();
        provider::export_user_preferences((int)$user->id);
        $this->assertFalse(writer::with_context(\context_system::instance())->has_any_data());

        set_user_preference('qtype_unibio_defaultmark', 2, $user);
        set_user_preference('qtype_unibio_penalty', 0.5, $user);
        set_user_preference('qtype_unibio_cascadegrading', 1, $user);
        set_user_preference('qtype_unibio_obfuscateimage', 0, $user);
        set_user_preference('qtype_unibio_interactionlog', 1, $user);
        set_user_preference('qtype_unibio_watermark', 'code,fullname', $user);
        provider::export_user_preferences((int)$user->id);
        $preferences = writer::with_context(\context_system::instance())->get_user_preferences('qtype_unibio');
        $this->assertEquals(2, $preferences->defaultmark->value);
        $this->assertSame('50%', $preferences->penalty->value);
        $this->assertSame(get_string('yes'), $preferences->cascadegrading->value);
        $this->assertSame(get_string('no'), $preferences->obfuscateimage->value);
        $this->assertSame(get_string('yes'), $preferences->interactionlog->value);
        $this->assertSame('code,fullname', $preferences->watermark->value);
    }
}
