<?php

namespace Modules\Rooms\Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Rooms\Models\Room;

/**
 * Creates twelve rooms on three floors. Room 105 is inactive, as if closed for maintenance.
 *
 * No tablet is paired, so pairing is tried for real from the Rooms screen.
 */
class DemoRoomSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * @var list<array{room_number: string, floor: string, is_active: bool}>
     */
    private const ROOMS = [
        ['room_number' => '101', 'floor' => '1', 'is_active' => true],
        ['room_number' => '102', 'floor' => '1', 'is_active' => true],
        ['room_number' => '103', 'floor' => '1', 'is_active' => true],
        ['room_number' => '104', 'floor' => '1', 'is_active' => true],
        ['room_number' => '105', 'floor' => '1', 'is_active' => false],
        ['room_number' => '201', 'floor' => '2', 'is_active' => true],
        ['room_number' => '202', 'floor' => '2', 'is_active' => true],
        ['room_number' => '203', 'floor' => '2', 'is_active' => true],
        ['room_number' => '204', 'floor' => '2', 'is_active' => true],
        ['room_number' => '205', 'floor' => '2', 'is_active' => true],
        ['room_number' => '301', 'floor' => '3', 'is_active' => true],
        ['room_number' => '302', 'floor' => '3', 'is_active' => true],
    ];

    public function run(): void
    {
        foreach (self::ROOMS as $room) {
            Room::query()->create($room);
        }
    }
}
