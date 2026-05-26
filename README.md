# ZoneAPITest

**Example plugin for [ZoneAPI](https://github.com/SyntaxStudiosRE/ZoneAPI)** — shows how to integrate ZoneAPI into your own PocketMine-PMMP plugin.

---

## What this does

This is a **reference implementation** showing the full ZoneAPI feature set:

- Registering custom zone types (`FACTION`, `KOTH`, `OPZONE`, `ARENA`, `WARZONE`)
- Listening to `ZoneEnterEvent` / `ZoneLeaveEvent` (title + chat on border cross)
- A `/ztest` command with all CRUD operations

---

## Commands (requires OP)

| Command | Description |
|---|---|
| `/ztest wand` | Receive the selection wand (HCF-style claim tool) |
| `/ztest create <name> [type]` | Create zone from wand selection (or 10×10 around you) |
| `/ztest remove <name>` | Delete a zone |
| `/ztest list` | List all registered zones |
| `/ztest here` | Show which zone you're standing in |
| `/ztest info <name>` | Full details of a zone |
| `/ztest flag <name> <add\|del> <flag>` | Manage zone flags |
| `/ztest meta <name> <key> [value]` | Read/write zone metadata |
| `/ztest types` | List all registered zone types |

---

## How to use this as a reference

Look at these files:

- [`ZoneAPITest.php`](src/zoneapitest/ZoneAPITest.php) — `onEnable()`: registering types, listener, command
- [`TestListener.php`](src/zoneapitest/listener/TestListener.php) — handling `ZoneEnterEvent` / `ZoneLeaveEvent`
- [`ZoneCommand.php`](src/zoneapitest/command/ZoneCommand.php) — full CRUD via `ZoneProvider`

---

## Installation

1. Install [ZoneAPI](https://github.com/SyntaxStudiosRE/ZoneAPI) first
2. Place `ZoneAPITest.phar` in `plugins/`
3. Start server → use `/ztest help`

---

<div align="center">
Made by <strong>Gio</strong> · <a href="https://github.com/SyntaxStudiosRE">SyntaxStudiosRE</a>
</div>
