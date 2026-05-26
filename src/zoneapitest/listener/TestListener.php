<?php

declare(strict_types=1);

namespace zoneapitest\listener;

use pocketmine\event\Listener;
use zoneapi\event\ZoneEnterEvent;
use zoneapi\event\ZoneLeaveEvent;
use zoneapi\event\ZoneRegisterEvent;
use zoneapi\event\ZoneRemoveEvent;

/**
 * Listener de prueba que muestra cómo reaccionar a eventos de ZoneAPI.
 */
final class TestListener implements Listener {

    /**
     * Se dispara cuando un jugador ENTRA a una zona diferente.
     * Este es el evento más usado — aquí va toda tu lógica de negocio.
     */
    public function onZoneEnter(ZoneEnterEvent $event): void {
        $player = $event->getPlayer();
        $from   = $event->getFromZone();
        $to     = $event->getToZone();

        // Mostrar título + subtitle al entrar
        $player->sendTitle(
            "§e" . $to->getDisplayName(),
            "§7Tipo: §f" . $to->getType()->getName() .
            ($to->getOwner() !== null ? " §7| Dueño: §f" . $to->getOwner() : ""),
            5, 30, 10
        );

        // Tip con los flags activos
        $flags = $to->getFlags();
        if (!empty($flags)) {
            $player->sendTip("§7Flags: §c" . implode(", ", $flags));
        }

        // Ejemplo: leer metadata custom
        $meta = $to->getAllMeta();
        if (!empty($meta)) {
            $player->sendMessage("§7[ZoneAPI] §aMeta de §e" . $to->getName() . "§a: §f" . json_encode($meta));
        }
    }

    /**
     * Se dispara cuando un jugador SALE de una zona.
     * No es cancellable.
     */
    public function onZoneLeave(ZoneLeaveEvent $event): void {
        $player = $event->getPlayer();
        $from   = $event->getFromZone();

        // Solo loguear si no es Wilderness (para no spamear)
        if ($from->getName() !== 'Wilderness') {
            $player->sendMessage("§7[ZoneAPI] §cSaliste de: §f" . $from->getDisplayName());
        }
    }

    /**
     * Se dispara ANTES de que una zona sea registrada (cancellable).
     * Útil para validar zonas antes de que entren al sistema.
     */
    public function onZoneRegister(ZoneRegisterEvent $event): void {
        $zone = $event->getZone();

        // Ejemplo: bloquear zonas con nombre muy corto
        if (strlen($zone->getName()) < 3) {
            $event->cancel();
            return;
        }

        // Puedes modificar la zona antes de guardarla:
        // $zone->setMeta("registered_by", "ZoneAPITest");
        // $event->setZone($zone);
    }

    /**
     * Se dispara cuando una zona es eliminada (cancellable).
     */
    public function onZoneRemove(ZoneRemoveEvent $event): void {
        // Ejemplo: proteger la zona "spawn" de ser eliminada
        // if ($event->getZone()->getName() === "spawn") {
        //     $event->cancel();
        // }
    }
}
