<?php

declare(strict_types=1);

namespace zoneapitest;

use pocketmine\plugin\PluginBase;
use zoneapitest\command\ZoneCommand;
use zoneapitest\listener\TestListener;

/**
 * Plugin de prueba para ZoneAPI.
 * Demuestra cómo integrar ZoneAPI desde un plugin externo.
 */
final class ZoneAPITest extends PluginBase {

    public function onEnable(): void {
        // 1. Registrar tipos custom para este plugin de prueba
        $this->registerCustomTypes();

        // 2. Registrar listener
        $this->getServer()->getPluginManager()->registerEvents(
            new TestListener(),
            $this
        );

        // 3. Registrar comando /ztest
        // ⚡ Igual que hcf-core-monster: solo por código, sin declarar en plugin.yml.
        // El primer argumento de register() es el fallback prefix (solo si hay conflicto).
        // Con "" como fallback, el comando siempre es /ztest sin prefijo.
        $this->getServer()->getCommandMap()->register('', new ZoneCommand());

        $this->getLogger()->info("§aZoneAPITest habilitado. Usa §e/ztest help §apara ver los comandos.");
    }

    private function registerCustomTypes(): void {
        // Así es como un dev registra sus propios tipos:
        \zoneapi\zone\ZoneType::register("FACTION");
        \zoneapi\zone\ZoneType::register("KOTH");
        \zoneapi\zone\ZoneType::register("OPZONE");
        \zoneapi\zone\ZoneType::register("ARENA");
        \zoneapi\zone\ZoneType::register("WARZONE");

        $this->getLogger()->info("§7Tipos custom registrados: FACTION, KOTH, OPZONE, ARENA, WARZONE");
    }
}
