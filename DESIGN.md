---
name: CvSU BaRG
description: Shop and facility reservations of the BaRG Unit, Cavite State University
colors:
  title-green: "#0c5432"
  action-green: "#0c6b3d"
  action-green-dark: "#0a5430"
  soft-green: "#eaf4ee"
  gold: "#e9b526"
  gold-dark: "#8a6400"
  mat: "#f4f8f5"
  white: "#ffffff"
  ink: "#1c2b23"
  text: "#43534a"
  muted: "#5b6c62"
  border: "#dde7e1"
  border-strong: "#b5c7bc"
typography:
  display:
    fontFamily: "Spectral, Georgia, serif"
    fontSize: "clamp(32px, 3.6vw, 46px)"
    fontWeight: 500
    lineHeight: 1.18
  body:
    fontFamily: "Public Sans Variable, system-ui, sans-serif"
    fontSize: "16px"
    fontWeight: 400
    lineHeight: 1.6
rounded:
  sm: "4px"
  control: "5px"
  panel: "0"
components:
  button-primary:
    backgroundColor: "{colors.action-green}"
    textColor: "{colors.white}"
    rounded: "{rounded.control}"
    padding: "9px 20px"
  button-primary-hover:
    backgroundColor: "{colors.action-green-dark}"
---

# Design System: CvSU BaRG

## Overview
**Creative North Star: "The campus window"**

A white page with real photos of the campus and the goods. Green names things and marks what can be pressed; gold only points at one thing at a time. The page is divided by thin lines and space, not by boxes.

## Colors
White first, university colours as highlights. The values live in `resources/css/base/variables.css`.
- **Title green**: page and section titles. **Action green**: buttons, links, checked fields.
- **Gold**: the line under the current link or tab, and the top line of the one panel with the next step (`.action-panel`).
- **Mat**: behind photos, filters, the footer and the admin sidebar.
- **Statuses**: pending is gold, reserved is blue, completed is green, cancelled is red. Charts use the lighter steps in `resources/js/modules/charts.js`.

## Typography
Spectral 500 for h1 and h2, dialogs and names of facilities. Public Sans for everything else, with tabular figures in tables. Both are bundled by Vite. The admin panel uses the same faces at 14.5px.

## Layout
Pages are at most 1400px wide with 16 to 64px margins. Lists of products are 4 columns on the home page, 3 beside the shop filters and 2 on phones. The admin sidebar is 252px wide.

## Elevation & Depth
Flat. Only the action panel, menus and dialogs have a shadow (`--shadow-lg`).

## Shapes
Controls have 5px corners, badges 4px, photos and panels none.

## Components
- **Section** (`.wg-box`): a line on top, no box.
- **Action panel** (`.action-panel`): gold line and shadow; one per page.
- **Product and facility card**: photo, facts, outlined button that fills on hover.
- **Figures** (`x-stat-card`): one row divided by lines; a dot only for a warning.
- **Home panel**: choosing a facility fades the photo to that facility. This is the one large movement of the site.

## Do's and Don'ts
### Do:
- **Do** use the tokens instead of new colours.
- **Do** show real photos; products without a cut-out in `resources/images/cutouts` use their normal photo.
### Don't:
- **Don't** put gold behind text or on more than one panel of a page.
- **Don't** wrap every section in a card.
