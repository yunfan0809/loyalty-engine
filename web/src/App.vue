<script setup lang="ts">
import { ref, computed, onMounted } from "vue";
import Frame from "./Frame.vue";
import { init, apply, type Wallet, type Command } from "./model";
import { demo, api, pending, task } from "./client";
const wallet = ref(init()),
  price = ref(210),
  coupon = ref(30),
  points = ref(100),
  day = ref(5),
  refundDay = ref(10);
const balance = computed(() =>
  wallet.value.lots.reduce(
    (n, l) =>
      n + (l.start <= wallet.value.day && l.end > wallet.value.day ? l.qty : 0),
    0,
  ),
);
const rows = computed(() =>
  Object.values(wallet.value.orders).sort(
    (a, b) => Number(b.request.id.slice(1)) - Number(a.request.id.slice(1)),
  ),
);
function load(s: Wallet) {
  wallet.value = s;
  day.value = s.day;
  refundDay.value = Math.max(s.day, refundDay.value);
}
onMounted(() => {
  if (!demo) task(async () => load(await api("wallet")));
});
function send(c: Command) {
  task(async () =>
    load(demo ? apply(wallet.value, c) : await api("orders", c)),
  );
}
function pay() {
  send({
    id: "T" + (rows.value.length + 1),
    day: day.value,
    action: "pay",
    price: price.value,
    coupon: coupon.value,
    points: points.value,
  });
}
</script>
<template>
  <Frame
    ><main>
      <section>
        <small>01　CHECKOUT</small>
        <h2>模擬結帳</h2>
        <form @submit.prevent="pay">
          <div class="grid">
            <label
              >商品金額<input
                type="number"
                min="1"
                max="100000"
                required
                v-model.number="price" /></label
            ><label
              >優惠券<input
                type="number"
                min="0"
                max="100000"
                required
                v-model.number="coupon"
            /></label>
          </div>
          <div class="grid">
            <label
              >使用點數<input
                type="number"
                min="0"
                max="230"
                required
                v-model.number="points" /></label
            ><label
              >交易日<input
                type="number"
                :min="wallet.day"
                max="50"
                required
                v-model.number="day"
            /></label>
          </div>
          <div class="line">
            預計實付 <b>NT$ {{ price - coupon - points }}</b>
          </div>
          <button class="wide" :disabled="pending">確認結帳 →</button>
        </form>
        <h3>試試跨效期退貨</h3>
        <p>
          用預設值結帳，再於第 10 天退貨。觀察 A
          批次失效後，有多少點能回到帳戶。
        </p>
      </section>
      <aside aria-live="polite">
        <div class="banner">
          第 {{ wallet.day }} 天 · 可用餘額<strong>{{ balance }} 點</strong>
        </div>
        <div class="line" v-for="l in wallet.lots" :key="l.id">
          <b>{{ l.id }} 批次</b
          ><span>第 {{ l.start }} 天生效 · 第 {{ l.end }} 天失效</span
          ><b>{{
            wallet.day >= l.end
              ? "已失效"
              : wallet.day < l.start
                ? "待生效"
                : l.qty + " 點"
          }}</b>
        </div>
        <h3>交易紀錄 · {{ rows.length }} 筆</h3>
        <p v-if="!rows.length">結帳後會在這裡列出各批次的扣點明細。</p>
        <label v-if="rows.some((r) => !r.refund)"
          >退貨日<select v-model.number="refundDay">
            <option v-for="d in 51 - wallet.day" :value="wallet.day + d - 1">
              第 {{ wallet.day + d - 1 }} 天
            </option>
          </select></label
        >
        <div v-for="r in rows" class="line" :key="r.request.id">
          <div>
            <b
              >{{ r.request.id }} · 第 {{ r.request.day }} 天 · 實付 NT$
              {{ r.cash }}</b
            >
            <p>
              <span v-for="(n, id) in r.used">{{ id }} −{{ n }}　</span>
            </p>
          </div>
          <b v-if="r.refund" class="chip"
            >第 {{ r.refund.day }} 天返還 {{ r.refund.restored }} 點，失效
            {{ r.refund.expired }} 點</b
          >
          <button
            v-else
            :disabled="pending"
            @click="
              send({ id: r.request.id, action: 'refund', day: refundDay })
            "
          >
            全額退貨
          </button>
          <button class="quiet" :disabled="pending" @click="send(r.request)">
            重送原訂單
          </button>
        </div>
      </aside>
    </main></Frame
  >
</template>
