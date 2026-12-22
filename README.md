# KeyHub digital marketplace

An English-language Eneba-inspired demo marketplace built for the Eneba internship assignment. React + TypeScript frontend, PHP REST API and SQLite database. All payments and digital keys are simulated. No real money is charged and generated keys are demo values.

## Run locally

Requirements: Node.js 18+ and PHP 8.1+ with PDO SQLite enabled.

1. Open a terminal in the project root and run `php -S 127.0.0.1:8000 -t backend backend/index.php`.
2. In a second terminal run `cd frontend`, `npm install`, then `npm run dev`.
3. Open the local URL printed by Vite, usually `http://localhost:5173`.

The API seeds sample products into `backend/marketplace.sqlite` on first request. The Vite proxy forwards `/api` requests to the PHP server.

## Deploy on Render

The repository includes a Dockerfile and `render.yaml` for a single free web service. In Render, choose **New → Blueprint**, connect `hamidamirov/eneba-task`, and apply the `render.yaml` plan. Render will build the React app and serve it with the PHP API from one service. The free instance can sleep when idle, and its local SQLite file is temporary, so demo accounts and orders may reset after a restart or redeploy.

## Included

- Product marketplace with search, category/platform filters and sorting
- Homepage deals and category sections using products supplied by the PHP API
- Product details with several seller offers
- Cart and simulated checkout with a demo key
- Basic registration/sign-in endpoint and order history
- Responsive Eneba-inspired styling

## Before submission

Submit the GitHub project link and the public Render URL. Save the complete AI conversation history in `ai-chat-history.md` before emailing the registration contact. Keep all payment and key flows marked as demo.
