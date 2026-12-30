# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- Customers, an even mix with no group clearly the largest (confirmed by the owner): students and staff of Cavite State University (CvSU), and visitors from outside the campus. They buy university goods, or reserve a dormitory place, a room, a hall or the pool. Phones and computers matter equally.
- Office staff (role ADM) who run the shop and the facilities at a desk: orders, stock, reservations, payments, content, people.
- The director (role DIR), who reads dashboards and reports.

## Product Purpose

The online counter of the CvSU Business Affairs and Resource Generation (BaRG) office. Customers order goods online and pick them up and pay at the office; they reserve campus facilities, upload the required papers and follow the request. Success: a customer finishes an order or a reservation without help, and staff find and process it without searching.

## Positioning

One university office sells the official CvSU goods and rents out the campus's own halls, dormitories, rooms and pool. No other shop can offer these.

## Operating Context

- Orders: choose product and variant, cart, choose a pick-up date and time slot, reserve, claim and pay at the office. There is no online payment.
- Reservations: choose the facility, dates, price type and add-ons, upload qualification or discount proof where asked, wait for the office's approval, pay in the office.
- Admin work happens daily on office computers, with long tables and printed or PDF reports.

## Capabilities and Constraints

- Laravel 11, Blade, Vite, Bootstrap 5, jQuery, FullCalendar, ApexCharts, SweetAlert2. Routes, route names, form fields, roles, permissions, the database and both processes must stay exactly as they are.
- Facility types: individual (dormitories), whole place (Rolle Hall, Icon), both (International House II, Swimming Pool).
- Some products have a base price of 0; their price comes from variants. Never show a price or a discount that the data does not back.
- Only customers who picked up an order or finished a stay can review. There are no reviews yet.

## Brand Commitments

- Keep the CvSU and BaRG logos and stay in the university's green and gold family (confirmed by the owner).
- Name in use: CvSU BaRG.

## Evidence on Hand

- Real product photos in `public/uploads`, facility photos in `public/storage/facilities`, campus photo `public/images/campus-*.webp`.
- No testimonials, customer numbers or awards. Do not invent them.

## Product Principles

1. The goods and the places lead; the interface stays behind them.
2. Always say what happens next: pick-up, approval, payment.
3. It must be recognisably CvSU, not any school or any shop.
4. Staff screens favour finding and finishing work over summary decoration.
5. Only true information: no false scarcity, reviews or discounts.

## What the owner rejects in the previous design

Everything in cards, a generic home page, no CvSU character, an admin side that looks like a template.
