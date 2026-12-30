<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Minus, Plus, Receipt, Search, UtensilsCrossed } from '@lucide/vue';
import { computed, reactive, ref } from 'vue';
import { toast } from 'vue-sonner';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface MenuOption {
    id: number;
    jastip_session_id: number;
    name: string;
    image_url: string | null;
    price: number;
    is_stock_limited: boolean;
    stock_quantity: number | null;
    session?: { id: number; name: string; status: string } | null;
}

interface SessionOption {
    id: number;
    name: string;
    status: string;
}

interface PaymentMethodOption {
    value: 'cash' | 'transfer' | 'qris';
    label: string;
}

const props = defineProps<{
    session: SessionOption;
    menus: MenuOption[];
    paymentMethods: PaymentMethodOption[];
}>();

const search = ref('');
const quantities = reactive<Record<number, number>>({});
for (const menu of props.menus) {
    quantities[menu.id] = 0;
}

const form = useForm({
    jastip_session_id: props.session.id,
    customer_name: '',
    payment_method: 'cash' as 'cash' | 'transfer' | 'qris',
    is_paid_now: true,
    notes: '',
    items: [] as Array<{ session_menu_id: number; quantity: number }>,
});

const formatCurrency = (amount: number): string => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(amount);
};

const filteredMenus = computed(() => {
    const keyword = search.value.trim().toLowerCase();
    if (!keyword) {
        return props.menus;
    }
    return props.menus.filter((menu) => menu.name.toLowerCase().includes(keyword));
});

const maxStock = (menu: MenuOption): number => {
    if (!menu.is_stock_limited) {
        return 999;
    }
    return menu.stock_quantity ?? 0;
};

const increment = (menu: MenuOption) => {
    const current = quantities[menu.id] ?? 0;
    if (current < maxStock(menu)) {
        quantities[menu.id] = current + 1;
    }
};

const decrement = (menu: MenuOption) => {
    const current = quantities[menu.id] ?? 0;
    if (current > 0) {
        quantities[menu.id] = current - 1;
    }
};

const selectedItems = computed(() => {
    return props.menus
        .filter((menu) => (quantities[menu.id] ?? 0) > 0)
        .map((menu) => ({
            menu,
            quantity: quantities[menu.id] ?? 0,
            subtotal: menu.price * (quantities[menu.id] ?? 0),
        }));
});

const totalAmount = computed(() => {
    return selectedItems.value.reduce((sum, item) => sum + item.subtotal, 0);
});

const submit = () => {
    form.items = selectedItems.value.map((item) => ({
        session_menu_id: item.menu.id,
        quantity: item.quantity,
    }));

    if (form.items.length === 0) {
        toast.error('Pilih minimal satu item terlebih dahulu.');
        return;
    }

    form.post('/on-spot', {
        onSuccess: () => {
            toast.success('Transaksi on the spot berhasil dicatat!');
        },
        onError: () => {
            toast.error('Gagal mencatat transaksi. Periksa kembali isian.');
        },
    });
};
</script>

<template>
    <div class="space-y-6 p-6">
        <Head title="Kasir On the Spot" />

        <div class="space-y-1">
            <Link
                href="/on-spot"
                class="inline-flex items-center text-sm text-muted-foreground hover:text-foreground"
            >
                <ArrowLeft class="mr-1 h-4 w-4" />
                Ganti sesi
            </Link>
            <h1 class="text-2xl font-bold tracking-tight">Kasir On the Spot — {{ session.name }}</h1>
            <p class="text-sm text-muted-foreground">
                Catat transaksi pembelian langsung dengan pembayaran tunai, transfer, atau QRIS.
            </p>
        </div>

        <form class="grid gap-6 lg:grid-cols-3" @submit.prevent="submit">
            <div class="space-y-4 lg:col-span-2">
                <div class="relative">
                    <Search class="absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
                    <Input v-model="search" class="pl-8" placeholder="Cari menu..." />
                </div>

                <InputError :message="form.errors.items" />

                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    <article
                        v-for="menu in filteredMenus"
                        :key="menu.id"
                        class="group flex flex-col overflow-hidden rounded-xl border bg-card transition-all duration-200 hover:-translate-y-0.5 hover:border-primary/50"
                        :class="(quantities[menu.id] ?? 0) > 0 ? 'border-emerald-500 ring-2 ring-emerald-500/20' : ''"
                    >
                        <div class="relative aspect-[4/3] w-full overflow-hidden bg-muted">
                            <img
                                v-if="menu.image_url"
                                :src="menu.image_url"
                                :alt="menu.name"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center text-muted-foreground/50"
                            >
                                <UtensilsCrossed class="h-8 w-8" />
                            </div>

                            <Badge
                                v-if="menu.is_stock_limited"
                                variant="secondary"
                                class="absolute top-2 left-2 text-[10px] shadow-xs"
                            >
                                Stok {{ menu.stock_quantity ?? 0 }}
                            </Badge>

                            <span
                                v-if="(quantities[menu.id] ?? 0) > 0"
                                class="absolute top-2 right-2 flex h-6 min-w-6 items-center justify-center rounded-full bg-emerald-600 px-1.5 text-[11px] font-bold text-white shadow-sm"
                            >
                                {{ quantities[menu.id] }}
                            </span>
                        </div>

                        <div class="flex flex-1 flex-col justify-between gap-2.5 p-3">
                            <div>
                                <p class="line-clamp-2 text-sm font-semibold leading-snug">{{ menu.name }}</p>
                                <p class="mt-0.5 text-sm font-bold text-emerald-500">{{ formatCurrency(menu.price) }}</p>
                            </div>

                            <Button
                                v-if="(quantities[menu.id] ?? 0) === 0"
                                type="button"
                                variant="outline"
                                size="sm"
                                class="w-full"
                                :disabled="maxStock(menu) === 0"
                                @click="increment(menu)"
                            >
                                <Plus class="mr-1 h-3.5 w-3.5" />
                                {{ maxStock(menu) === 0 ? 'Habis' : 'Tambah' }}
                            </Button>

                            <div v-else class="flex w-full items-center justify-between rounded-md border bg-muted/50 p-1">
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon"
                                    class="h-7 w-7"
                                    @click="decrement(menu)"
                                >
                                    <Minus class="h-3.5 w-3.5" />
                                </Button>
                                <span class="text-xs font-bold">{{ quantities[menu.id] }}</span>
                                <Button
                                    type="button"
                                    variant="default"
                                    size="icon"
                                    class="h-7 w-7"
                                    :disabled="(quantities[menu.id] ?? 0) >= maxStock(menu)"
                                    @click="increment(menu)"
                                >
                                    <Plus class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </div>
                    </article>
                </div>
            </div>

            <div class="space-y-4 rounded-lg border bg-card p-5 lg:sticky lg:top-6 lg:self-start">
                <div class="flex items-center gap-2">
                    <Receipt class="h-5 w-5 text-primary" />
                    <h2 class="text-lg font-semibold">Ringkasan Transaksi</h2>
                </div>

                <div class="space-y-2">
                    <Label for="customer_name">Nama Pembeli</Label>
                    <Input id="customer_name" v-model="form.customer_name" placeholder="Nama pembeli" required />
                    <InputError :message="form.errors.customer_name" />
                </div>

                <div class="space-y-2">
                    <Label for="payment_method">Jenis Pembayaran</Label>
                    <select
                        id="payment_method"
                        v-model="form.payment_method"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring"
                    >
                        <option v-for="method in paymentMethods" :key="method.value" :value="method.value">
                            {{ method.label }}
                        </option>
                    </select>
                    <InputError :message="form.errors.payment_method" />
                </div>

                <div class="space-y-2">
                    <Label for="notes">Catatan (Opsional)</Label>
                    <Input id="notes" v-model="form.notes" placeholder="Catatan pesanan..." />
                </div>

                <div v-if="selectedItems.length > 0" class="space-y-1.5 border-t pt-3 text-sm">
                    <div v-for="item in selectedItems" :key="item.menu.id" class="flex justify-between">
                        <span>{{ item.menu.name }} × {{ item.quantity }}</span>
                        <span>{{ formatCurrency(item.subtotal) }}</span>
                    </div>
                    <div class="flex justify-between border-t pt-2 text-base font-bold">
                        <span>Total</span>
                        <span>{{ formatCurrency(totalAmount) }}</span>
                    </div>
                </div>

                <Button type="submit" class="w-full" size="lg" :disabled="form.processing || selectedItems.length === 0">
                    {{ form.processing ? 'Menyimpan...' : `Simpan Transaksi (${formatCurrency(totalAmount)})` }}
                </Button>
            </div>
        </form>
    </div>
</template>
