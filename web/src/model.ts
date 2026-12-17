export type Command = {
  id: string;
  action: "pay" | "refund";
  day: number;
  points?: number;
  coupon?: number;
  price?: number;
};
type Receipt = {
  request: Command;
  cash: number;
  used: Record<string, number>;
  refund?: { day: number; restored: number; expired: number };
};
export type Wallet = {
  day: number;
  lots: { id: string; start: number; end: number; qty: number }[];
  orders: Record<string, Receipt>;
};
export function init(): Wallet {
  return {
    day: 5,
    lots: [
      { id: "A", start: 1, end: 10, qty: 60 },
      { id: "B", start: 1, end: 30, qty: 120 },
      { id: "C", start: 15, end: 40, qty: 50 },
    ],
    orders: {},
  };
}
export function apply(wallet: Wallet, c: Command) {
  const s: Wallet = JSON.parse(JSON.stringify(wallet));
  const old = s.orders[c.id];
  if (c.action === "pay" && old) {
    if (JSON.stringify(old.request) !== JSON.stringify(c))
      throw Error("訂單編號已使用");
    return s;
  }
  if (c.action === "refund" && old?.refund) return s;
  if (c.day < s.day) throw Error("日期不可倒退");
  s.day = c.day;
  if (c.action === "refund") {
    if (!old) throw Error("無此訂單");
    let restored = 0,
      expired = 0;
    for (const lot of s.lots) {
      const points = old.used[lot.id] || 0;
      if (c.day >= lot.end) expired += points;
      else {
        lot.qty += points;
        restored += points;
      }
    }
    old.refund = { day: c.day, restored, expired };
  } else {
    let left = c.points!;
    const cash = c.price! - c.coupon! - left;
    if (cash < 0) throw Error("折抵超過商品金額");
    const used: Record<string, number> = {};
    for (const lot of s.lots.sort((a, b) => a.end - b.end)) {
      if (c.day >= lot.start && c.day < lot.end && left && lot.qty) {
        const n = Math.min(lot.qty, left);
        used[lot.id] = n;
        lot.qty -= n;
        left -= n;
      }
    }
    if (left) throw Error("可用點數不足");
    s.orders[c.id] = { cash, used, request: c };
  }
  return s;
}
