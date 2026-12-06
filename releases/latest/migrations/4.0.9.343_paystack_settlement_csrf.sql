-- Allow the signed server-to-server Paystack settlements relay through the
-- Central CSRF filter. Authentication and request integrity are verified by
-- Paystack_route_api::verifiedFleetRequest().
SELECT 1;
