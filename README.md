<div align="center">

# ZoneAPITest

**Reference/example plugin for [ZoneAPI](https://github.com/SyntaxStudiosRE/ZoneAPI)**

[![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4?style=flat-square&logo=php)](https://www.php.net/)
[![PocketMine-MP](https://img.shields.io/badge/PocketMine--MP-5.x-orange?style=flat-square)](https://pmmp.io/)

*Shows a full integration of ZoneAPI for PocketMine-MP developers.*

</div>

---

## What this is

ZoneAPITest is **not** a production plugin — it's a small, self-contained reference implementation that exercises every public feature of [ZoneAPI](https://github.com/SyntaxStudiosRE/ZoneAPI):

- Registering custom zone types (`FACTION`, `KOTH`, `OPZONE`, `ARENA`, `WARZONE`) in `onEnable()`
- Listening to `ZoneEnterEvent`, `ZoneLeaveEvent`, `ZoneRegisterEvent`, `ZoneRemoveEvent`
- Full zone CRUD (create, read, update flags/metadata, delete) via `ZoneProvider`
- Using the Zone Selection Wand end-to-end, including the 10×10-around-you fallback when no selection is active
- Registering a command programmatically (no `commands:` block in `plugin.yml`), the same pattern used by larger plugins that need runtime control over registration

If you're building a plugin on top of ZoneAPI, this repo is the fastest way to see working code instead of just reading API docs.

## Commands (require the `zoneapitest.zone` permission, default: op)

| Command | Description |
|---|---|
| `/ztest wand` | Receive the selection wand (HCF-`/f claim`-style claim tool) |
| `/ztest create <name> [type]` | Create a zone from the wand selection, or a 10×10 area centered on you if no selection is active |
| `/ztest remove <name>` | Delete a zone |
| `/ztest list` | List all registered zones with type/volume/flag count |
| `/ztest here` | Show the zone you're currently standing in |
| `/ztest info <name>` | Full details of a zone (type, world, corners, volume, owner, flags, metadata, creation date) |
| `/ztest flag <name> <add\|del> <flag>` | Add or remove a flag on a zone |
| `/ztest meta <name> <key> [value]` | Read a metadata value, or write one (auto-detects int/float/bool/string) |
| `/ztest types` | List every registered zone type, tagging which are built-in vs. custom |
| `/ztest help` | Show command usage |

## How to use this as a reference

Read these files in this order:

1. [`src/zoneapitest/ZoneAPITest.php`](src/zoneapitest/ZoneAPITest.php) — `onEnable()`: registering custom `ZoneType`s, the listener, and the `/ztest` command via `getCommandMap()->register()` instead of `plugin.yml`
2. [`src/zoneapitest/listener/TestListener.php`](src/zoneapitest/listener/TestListener.php) — reacting to `ZoneEnterEvent`/`ZoneLeaveEvent` (titles, tips, reading flags and metadata) and validating/cancelling in `ZoneRegisterEvent`/`ZoneRemoveEvent`
3. [`src/zoneapitest/command/ZoneCommand.php`](src/zoneapitest/command/ZoneCommand.php) — the full CRUD flow: reading the active `SelectionManager`/`SelectionSession`, checking `ZoneProvider::isAreaOverlapping()` before creating a zone, and managing flags/metadata through `ZoneProvider::updateZone()`

## Installation

1. Install [ZoneAPI](https://github.com/SyntaxStudiosRE/ZoneAPI) first — this plugin declares `depend: [ZoneAPI]` and will not load without it.
2. Place `ZoneAPITest.phar` in your server's `plugins/` folder.
3. Start the server, then run `/ztest help` in-game.

## Requirements

- [ZoneAPI](https://github.com/SyntaxStudiosRE/ZoneAPI) installed on the same server
- PocketMine-MP **5.x** (`api: 5.0.0`)
- PHP 8.1+

---

<div align="center">
Made by <strong>Gio</strong> · <a href="https://github.com/SyntaxStudiosRE">SyntaxStudiosRE</a>
</div>
