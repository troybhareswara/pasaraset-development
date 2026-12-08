<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum VehicleFeature: string implements HasLabel
{
    // Mobil
    case AirConditioning = 'ac';
    case PowerSteering = 'power_steering';
    case PowerWindow = 'power_window';
    case CentralLock = 'central_lock';
    case Airbag = 'airbag';
    case ReverseCamera = 'reverse_camera';
    case ParkingSensor = 'parking_sensor';
    case HeadUnit = 'head_unit';
    case Sunroof = 'sunroof';
    case CruiseControl = 'cruise_control';
    case LeatherSeats = 'leather_seats';
    case ThirdRow = 'third_row';
    // Bersama
    case Abs = 'abs';
    case Keyless = 'keyless';
    case AlloyWheels = 'alloy_wheels';
    // Motor
    case DiscBrake = 'disc_brake';
    case LedLights = 'led_lights';
    case UsbCharger = 'usb_charger';
    case DigitalPanel = 'digital_panel';

    public function getLabel(): string
    {
        return __('enums.vehicle_feature.'.$this->value);
    }

    /** @return list<self> */
    public static function forCategory(AssetCategory $category): array
    {
        return match ($category) {
            AssetCategory::Car => [self::AirConditioning, self::PowerSteering, self::PowerWindow, self::CentralLock, self::Airbag, self::Abs, self::ReverseCamera, self::ParkingSensor, self::HeadUnit, self::Keyless, self::Sunroof, self::CruiseControl, self::LeatherSeats, self::ThirdRow, self::AlloyWheels],
            AssetCategory::Motorcycle => [self::Abs, self::Keyless, self::DiscBrake, self::LedLights, self::UsbCharger, self::DigitalPanel, self::AlloyWheels],
            AssetCategory::Other => [],
        };
    }
}
