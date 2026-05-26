<?php

declare(strict_types=1);

namespace zoneapitest\command;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\item\StringToItemParser;
use pocketmine\player\Player;
use pocketmine\world\Position;
use zoneapi\api\ZoneProvider;
use zoneapi\ZoneAPI;
use zoneapi\zone\Zone;
use zoneapi\zone\ZoneCuboid;
use zoneapi\zone\ZoneFlags;
use zoneapi\zone\ZoneType;

/**
 * Comando /zone para probar ZoneAPI en el servidor.
 *
 * Subcomandos:
 *   /zone wand                             → Recibe el item de selección
 *   /zone create <nombre> [tipo]           → Crea zona desde selección (o 10x10 si no hay)
 *   /zone remove <nombre>                  → Elimina una zona
 *   /zone list                             → Lista todas las zonas
 *   /zone here                             → Muestra la zona donde estás
 *   /zone info <nombre>                    → Detalles de una zona
 *   /zone flag <nombre> <add|del> <flag>   → Gestiona flags
 *   /zone meta <nombre> <clave> [valor]    → Lee/escribe metadata
 *   /zone types                            → Lista todos los tipos registrados
 *   /zone help                             → Muestra ayuda
 */
final class ZoneCommand extends Command {

    public function __construct() {
        parent::__construct(
            'ztest',
            'Comandos de prueba de ZoneAPI',
            '/ztest <wand|create|remove|list|here|info|flag|meta|types|help>',
        );
        $this->setPermission('zoneapitest.zone');
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void {
        $sub = strtolower($args[0] ?? 'help');

        match ($sub) {
            'wand'   => $this->handleWand($sender),
            'create' => $this->handleCreate($sender, $args),
            'remove' => $this->handleRemove($sender, $args),
            'list'   => $this->handleList($sender),
            'here'   => $this->handleHere($sender),
            'info'   => $this->handleInfo($sender, $args),
            'flag'   => $this->handleFlag($sender, $args),
            'meta'   => $this->handleMeta($sender, $args),
            'types'  => $this->handleTypes($sender),
            default  => $this->handleHelp($sender),
        };
    }

    // ── Subcomandos ──────────────────────────────────────────────────

    /**
     * /zone wand
     * Entrega el Zone Selection Wand al jugador.
     */
    private function handleWand(CommandSender $sender): void {
        if (!($sender instanceof Player)) {
            $sender->sendMessage("§cSolo en el juego.");
            return;
        }

        // Obtener el item de wand configurado en ZoneAPI
        $config   = ZoneAPI::getInstance()->getConfig();
        $wandId   = $config->getNested('selection.wand_item', 'wooden_axe');
        $wandName = $config->getNested('selection.wand_name', '§6Zone Selection Wand');

        $item = StringToItemParser::getInstance()->parse($wandId);

        if ($item === null) {
            $sender->sendMessage("§cError: Item '§f{$wandId}§c' no encontrado. Revisa selection.wand_item en config.yml.");
            return;
        }

        $item->setCustomName($wandName);
        $item->setCount(1);

        $sender->getInventory()->addItem($item);
        $sender->sendMessage("§a✔ Recibiste el §6Zone Selection Wand§a.");
        $sender->sendMessage("§7  §e🖱 Click izquierdo §7en bloque → Posición 1 (esquina A)");
        $sender->sendMessage("§7  §e🖱 Click derecho §7en bloque  → Posición 2 (esquina B)");
        $sender->sendMessage("§7  Luego usa §f/zone create <nombre> [tipo] §7para crear la zona.");
    }

    /**
     * /zone create <nombre> [tipo]
     * Si el jugador tiene una selección activa con el wand, la usa.
     * Si no, crea una zona 10x10 centrada en la posición del jugador.
     */
    private function handleCreate(CommandSender $sender, array $args): void {
        if (!($sender instanceof Player)) {
            $sender->sendMessage("§cEste comando solo puede usarse en el juego.");
            return;
        }

        if (!isset($args[1])) {
            $sender->sendMessage("§cUso: §f/zone create <nombre> [tipo]");
            $sender->sendMessage("§7Ejemplo con wand:   §f/zone create mi_spawn SPAWN");
            $sender->sendMessage("§7Ejemplo sin wand:   §f/zone create mi_zona (10x10 alrededor tuyo)");
            return;
        }

        $name = $args[1];
        $type = ZoneType::fromString($args[2] ?? 'GENERIC');

        if (ZoneProvider::zoneExists($name)) {
            $sender->sendMessage("§cYa existe una zona llamada '§f{$name}§c'.");
            return;
        }

        // 1. Intentar usar la selección del wand
        $selectionMgr = ZoneAPI::getInstance()->getSelectionManager();
        $session      = $selectionMgr->getSession($sender);

        if ($session->isComplete()) {
            $cuboid = $session->toZoneCuboid();

            // Verificar solapamiento
            if (ZoneProvider::isAreaOverlapping($session->getPos1(), $session->getPos2())) {
                $sender->sendMessage("§c¡El área seleccionada se solapa con una zona existente!");
                return;
            }

            $zone = new Zone(name: $name, cuboid: $cuboid, type: $type);
            $zone->setMeta("created_by", $sender->getName());

            ZoneProvider::registerZone($zone);

            $dims = $session->getDimensions();
            $sender->sendMessage("§a✔ Zona '§f{$name}§a' creada desde selección wand.");
            $sender->sendMessage("§7  Tipo: §f{$type->getName()} §7| Tamaño: §f{$dims['x']}×{$dims['z']} §7bloques");

            // Limpiar sesión — el API destruye las torres automáticamente
            $selectionMgr->clearSession($sender);

            // Quitar el wand del inventario (igual que HCF al confirmar claim)
            $this->removeWandFromInventory($sender);
            return;
        }

        // 2. Fallback: 10x10 centrado en el jugador (si no hay selección)
        $pos  = $sender->getPosition();
        $size = 10;

        $pos1 = Position::fromObject($pos->subtract($size, 0, $size), $pos->getWorld());
        $pos2 = Position::fromObject($pos->add($size, 0, $size), $pos->getWorld());

        if (ZoneProvider::isAreaOverlapping($pos1, $pos2)) {
            $sender->sendMessage("§c¡El área se solapa con una zona existente!");
            $sender->sendMessage("§7Usa §f/zone wand §7para seleccionar un área específica.");
            return;
        }

        $cuboid = new ZoneCuboid($pos1, $pos2);
        $zone   = new Zone(name: $name, cuboid: $cuboid, type: $type);
        $zone->setMeta("created_by", $sender->getName());

        ZoneProvider::registerZone($zone);

        $sender->sendMessage("§a✔ Zona '§f{$name}§a' creada (§7sin selección wand — 10×10 centrada§a).");
        $sender->sendMessage("§7  Usa §f/zone wand §7para seleccionar un área exacta.");
    }

    /**
     * /zone remove <nombre>
     */
    private function handleRemove(CommandSender $sender, array $args): void {
        if (!isset($args[1])) {
            $sender->sendMessage("§cUso: §f/zone remove <nombre>");
            return;
        }

        $name = $args[1];

        if (!ZoneProvider::zoneExists($name)) {
            $sender->sendMessage("§cNo existe ninguna zona llamada '§f{$name}§c'.");
            return;
        }

        ZoneProvider::removeZone($name);
        $sender->sendMessage("§a✔ Zona '§f{$name}§a' eliminada.");
    }

    /**
     * /zone list
     */
    private function handleList(CommandSender $sender): void {
        $zones = ZoneProvider::getAllZones();

        if (empty($zones)) {
            $sender->sendMessage("§7No hay zonas. Usa §f/zone wand §7+ §f/zone create <nombre>§7.");
            return;
        }

        $sender->sendMessage("§e══ Zonas Registradas (" . count($zones) . ") ══");

        foreach ($zones as $zone) {
            $dims  = $zone->getCuboid()->getVolume();
            $flags = count($zone->getFlags());
            $sender->sendMessage(
                "§7• §f{$zone->getDisplayName()} §7[§e" . $zone->getType()->getName() . "§7] " .
                "§7Vol: §f{$dims}§7 Flags: §f{$flags}"
            );
        }
    }

    /**
     * /zone here
     */
    private function handleHere(CommandSender $sender): void {
        if (!($sender instanceof Player)) {
            $sender->sendMessage("§cSolo en el juego.");
            return;
        }

        $zone = ZoneProvider::getZoneAt($sender->getPosition());

        $sender->sendMessage("§e══ Tu zona actual ══");
        $sender->sendMessage("§7Nombre: §f" . $zone->getDisplayName());
        $sender->sendMessage("§7Tipo:   §f" . $zone->getType()->getName());
        $sender->sendMessage("§7Dueño:  §f" . ($zone->getOwner() ?? "ninguno"));
        $sender->sendMessage("§7Flags:  §f" . (empty($zone->getFlags()) ? "ninguno" : implode(", ", $zone->getFlags())));

        $meta = $zone->getAllMeta();
        if (!empty($meta)) {
            $sender->sendMessage("§7Meta:   §f" . json_encode($meta, JSON_UNESCAPED_UNICODE));
        }
    }

    /**
     * /zone info <nombre>
     */
    private function handleInfo(CommandSender $sender, array $args): void {
        if (!isset($args[1])) {
            $sender->sendMessage("§cUso: §f/zone info <nombre>");
            return;
        }

        $zone = ZoneProvider::getZoneByName($args[1]);

        if ($zone === null) {
            $sender->sendMessage("§cNo existe la zona '§f{$args[1]}§c'.");
            return;
        }

        $cuboid = $zone->getCuboid();
        $sender->sendMessage("§e══ " . $zone->getDisplayName() . " ══");
        $sender->sendMessage("§7Tipo:     §f" . $zone->getType()->getName());
        $sender->sendMessage("§7World:    §f" . $cuboid->getWorld()->getFolderName());
        $sender->sendMessage("§7Esquinas: §f" . $cuboid->getXMin() . "," . $cuboid->getZMin() . " §7→ §f" . $cuboid->getXMax() . "," . $cuboid->getZMax());
        $sender->sendMessage("§7Volumen:  §f" . $cuboid->getVolume() . " §7bloques²");
        $sender->sendMessage("§7Dueño:    §f" . ($zone->getOwner() ?? "ninguno"));
        $sender->sendMessage("§7Flags:    §f" . (empty($zone->getFlags()) ? "ninguno" : implode(", ", $zone->getFlags())));
        $sender->sendMessage("§7Meta:     §f" . (empty($zone->getAllMeta()) ? "vacío" : json_encode($zone->getAllMeta(), JSON_UNESCAPED_UNICODE)));
        $sender->sendMessage("§7Creada:   §f" . date("Y-m-d H:i:s", $zone->getCreatedAt()));
    }

    /**
     * /zone flag <nombre> <add|del> <flag>
     */
    private function handleFlag(CommandSender $sender, array $args): void {
        if (count($args) < 4) {
            $sender->sendMessage("§cUso: §f/zone flag <nombre> <add|del> <flag>");
            $sender->sendMessage("§7Ejemplo: §f/zone flag mi_zona add deny_pvp");
            return;
        }

        $zone = ZoneProvider::getZoneByName($args[1]);

        if ($zone === null) {
            $sender->sendMessage("§cNo existe la zona '§f{$args[1]}§c'.");
            return;
        }

        $action = strtolower($args[2]);
        $flag   = strtolower($args[3]);

        if ($action === 'add') {
            $zone->addFlag($flag);
            $sender->sendMessage("§a✔ Flag '§f{$flag}§a' agregado a '§f{$args[1]}§a'.");
        } elseif (in_array($action, ['del', 'remove'], true)) {
            $zone->removeFlag($flag);
            $sender->sendMessage("§a✔ Flag '§f{$flag}§a' removido de '§f{$args[1]}§a'.");
        } else {
            $sender->sendMessage("§cUsa §fadd §co §fdel§c.");
            return;
        }

        ZoneProvider::updateZone($zone);
    }

    /**
     * /zone meta <nombre> <clave> [valor]
     */
    private function handleMeta(CommandSender $sender, array $args): void {
        if (count($args) < 3) {
            $sender->sendMessage("§cUso: §f/zone meta <nombre> <clave> [valor]");
            return;
        }

        $zone = ZoneProvider::getZoneByName($args[1]);

        if ($zone === null) {
            $sender->sendMessage("§cNo existe la zona '§f{$args[1]}§c'.");
            return;
        }

        $key = $args[2];

        if (!isset($args[3])) {
            $val = $zone->getMeta($key);
            $sender->sendMessage($val === null
                ? "§7Clave '§f{$key}§7' no existe."
                : "§7[§f{$args[1]}§7] §e{$key} §7= §f" . json_encode($val));
            return;
        }

        $raw   = $args[3];
        $value = match (true) {
            is_numeric($raw) && str_contains($raw, '.') => (float) $raw,
            is_numeric($raw)                            => (int) $raw,
            strtolower($raw) === 'true'                 => true,
            strtolower($raw) === 'false'                => false,
            default                                     => $raw,
        };

        $zone->setMeta($key, $value);
        ZoneProvider::updateZone($zone);
        $sender->sendMessage("§a✔ §e{$key} §7= §f" . json_encode($value) . " §7en '§f{$args[1]}§7'.");
    }

    /**
     * /zone types
     */
    private function handleTypes(CommandSender $sender): void {
        $builtIn = ['GENERIC', 'SAFE', 'PROTECTED', 'PVP', 'NO_PVP', 'SPAWN'];
        $sender->sendMessage("§e══ Tipos de Zona ══");

        foreach (ZoneType::getAll() as $name => $type) {
            $tag = in_array($name, $builtIn, true) ? "§7(built-in)" : "§a(custom)";
            $sender->sendMessage("§7• §f{$name} {$tag}");
        }
    }

    /**
     * /zone help
     */
    private function handleHelp(CommandSender $sender): void {
        $sender->sendMessage("§e══ ZoneAPI Test — Comandos ══");
        $sender->sendMessage("§f/ztest wand                          §7— Recibe el item de selección");
        $sender->sendMessage("§f/ztest create §e<nombre> §7[tipo]      §7— Crea zona (desde wand o 10×10)");
        $sender->sendMessage("§f/ztest remove §e<nombre>              §7— Elimina una zona");
        $sender->sendMessage("§f/ztest list                          §7— Lista todas las zonas");
        $sender->sendMessage("§f/ztest here                          §7— Zona donde estás parado");
        $sender->sendMessage("§f/ztest info §e<nombre>                §7— Info completa de una zona");
        $sender->sendMessage("§f/ztest flag §e<n> <add|del> <flag>    §7— Gestiona flags");
        $sender->sendMessage("§f/ztest meta §e<n> <clave> [val]       §7— Lee/escribe metadata");
        $sender->sendMessage("§f/ztest types                         §7— Lista tipos registrados");
    }

    // ── Internos ─────────────────────────────────────────────────────

    /**
     * Quita el wand del inventario del jugador al confirmar la creación de una zona.
     * El item se identifica por tipo (coincide con wand_item del config).
     */
    private function removeWandFromInventory(Player $player): void {
        $config  = ZoneAPI::getInstance()->getConfig();
        $wandId  = $config->getNested('selection.wand_item', 'wooden_axe');
        $wandItem = \pocketmine\item\StringToItemParser::getInstance()->parse($wandId);

        if ($wandItem === null) return;

        $inventory = $player->getInventory();

        foreach ($inventory->getContents() as $slot => $item) {
            if ($item->getTypeId() === $wandItem->getTypeId()) {
                $inventory->clear($slot);
                break; // Solo quitar el primer wand encontrado
            }
        }
    }
}
