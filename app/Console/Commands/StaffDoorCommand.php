<?php

namespace App\Console\Commands;

use App\Support\StaffDoor;
use Illuminate\Console\Command;

/** The way back in when every device is locked out. */
class StaffDoorCommand extends Command
{
    protected $signature = 'staff-door {action=show : show, on or off}';

    protected $description = 'Show the private staff link, or switch the protection of the sign-in page on or off';

    public function handle(): int
    {
        match ($this->argument('action')) {
            'on' => StaffDoor::turnOn(),
            'off' => StaffDoor::turnOff(),
            default => null,
        };
        $this->line('Protection: '.(StaffDoor::isOn() ? 'ON' : 'OFF'));
        if (StaffDoor::isOn()) {
            $this->line('Staff link: '.StaffDoor::link());
        }

        return self::SUCCESS;
    }
}
