import { it, expect } from "vitest";
import { init, apply } from "./model";
const cmd = {
  id: "T1",
  action: "pay" as const,
  price: 210,
  points: 100,
  coupon: 30,
  day: 5,
};
it.each([
  [8, 100],
  [10, 40],
  [30, 0],
])("refund day %i", (day, n) => {
  const w = apply(init(), cmd);
  expect(apply(w, cmd)).toEqual(w);
  expect(
    apply(w, { id: "T1", action: "refund", day }).orders.T1.refund?.restored,
  ).toBe(n);
});
it("rejects overspending", () =>
  expect(() => apply(init(), { ...cmd, price: 300, points: 190 })).toThrow());
