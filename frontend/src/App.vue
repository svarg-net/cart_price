<template>
  <div class="app">
    <h1>🛒 Корзина магазина спортпита</h1>

    <div class="cart">
      <div v-for="(item, index) in items" :key="index" class="cart-item">
        <select v-model.number="item.product_id">
          <option :value="1">Whey Protein 1kg — 3000₽</option>
          <option :value="2">BCAA 500g — 1500₽</option>
          <option :value="3">Футболка Logo — 1200₽</option>
          <option :value="4">Шейкер — 500₽</option>
        </select>
        <input type="number" v-model.number="item.quantity" min="1" class="qty" />
        <button @click="items.splice(index, 1)" class="btn-remove">✕</button>
      </div>

      <button @click="addItem" class="btn-add">+ Добавить товар</button>
    </div>

    <div class="options">
      <label>
        <input type="checkbox" v-model="is_registered" />
        Зарегистрированный покупатель (−5%)
      </label>

      <input
          type="text"
          v-model="promo_code"
          placeholder="Промокод (WELCOME10, BIG20)"
          class="promo"
      />

      <div class="delivery">
        <label><input type="radio" value="standard" v-model="delivery_type" /> Обычная</label>
        <label><input type="radio" value="express" v-model="delivery_type" /> Экспресс</label>
      </div>
    </div>

    <button @click="calculate" class="btn-calc" :disabled="loading">
      {{ loading ? 'Считаем...' : 'Рассчитать' }}
    </button>

    <div v-if="error" class="error">{{ error }}</div>

    <div v-if="result" class="result">
      <h3>Результат:</h3>
      <ul>
        <li v-for="line in result.lines" :key="line.product_id">
          {{ line.name }} × {{ line.qty }} = {{ line.total }} ₽
          <span v-if="line.category_discount > 0" class="badge">
            −{{ line.category_discount }}% категория
          </span>
        </li>
      </ul>

      <p>Сумма товаров: <b>{{ result.subtotal }} ₽</b></p>
      <p v-if="result.promo_discount > 0">
        Промокод {{ result.applied_promo }}: <span class="discount">−{{ result.promo_discount }} ₽</span>
      </p>
      <p>Доставка: {{ result.delivery_cost }} ₽</p>
      <p v-if="result.gift" class="gift">🎁 Подарок: {{ result.gift.name }}</p>

      <h2>Итого: {{ result.grand_total }} ₽</h2>

      <div class="payments">
        <p>Платёж 1 (Юрлицо 1): {{ result.payments.entity_1 }} ₽</p>
        <p>Платёж 2 (Юрлицо 2): {{ result.payments.entity_2 }} ₽</p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'

const items = ref([{ product_id: 1, quantity: 1 }])
const is_registered = ref(false)
const promo_code = ref('')
const delivery_type = ref('standard')
const result = ref(null)
const error = ref(null)
const loading = ref(false)

const addItem = () => {
  items.value.push({ product_id: 1, quantity: 1 })
}

const calculate = async () => {
  loading.value = true
  error.value = null
  result.value = null

  try {
    const res = await fetch('/api/cart/calculate', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        items: items.value,
        is_registered: is_registered.value,
        promo_code: promo_code.value,
        delivery_type: delivery_type.value,
      }),
    })

    const data = await res.json()

    if (!res.ok) {
      throw new Error(data.error || 'Ошибка сервера')
    }

    if (!data.success) {
      throw new Error(data.error || 'Неизвестная ошибка')
    }

    result.value = data.data
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}
</script>

<style>
body {
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  max-width: 700px;
  margin: 20px auto;
  padding: 0 20px;
  background: #f5f5f5;
}
.cart-item {
  display: flex;
  gap: 10px;
  margin-bottom: 10px;
  align-items: center;
}
.cart-item select { flex: 1; padding: 8px; }
.qty { width: 70px; padding: 8px; }
.btn-remove {
  background: #e74c3c;
  color: white;
  border: none;
  width: 32px;
  height: 32px;
  border-radius: 4px;
  cursor: pointer;
}
.btn-add {
  background: #3498db;
  color: white;
  border: none;
  padding: 8px 16px;
  border-radius: 4px;
  cursor: pointer;
  margin-bottom: 20px;
}
.options {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-bottom: 20px;
}
.promo {
  padding: 8px;
  width: 100%;
  box-sizing: border-box;
}
.delivery { display: flex; gap: 15px; }
.btn-calc {
  background: #2ecc71;
  color: white;
  border: none;
  padding: 12px 24px;
  font-size: 16px;
  border-radius: 4px;
  cursor: pointer;
  width: 100%;
}
.btn-calc:disabled { opacity: 0.6; cursor: not-allowed; }
.error {
  background: #e74c3c;
  color: white;
  padding: 10px;
  border-radius: 4px;
  margin-top: 15px;
}
.result {
  background: white;
  padding: 20px;
  border-radius: 8px;
  margin-top: 20px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}
.result h2 { color: #2c3e50; }
.discount { color: #e74c3c; font-weight: bold; }
.gift { color: #27ae60; font-weight: bold; }
.badge {
  background: #f39c12;
  color: white;
  padding: 2px 6px;
  border-radius: 3px;
  font-size: 12px;
  margin-left: 8px;
}
.payments {
  margin-top: 15px;
  padding-top: 15px;
  border-top: 1px solid #eee;
}
</style>