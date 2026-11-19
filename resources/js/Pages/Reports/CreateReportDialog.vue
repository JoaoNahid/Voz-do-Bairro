<script setup lang="ts">
import { ref, watch } from 'vue';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogFooter,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Badge } from '@/components/ui/badge';
import { useToast } from '@/components/ui/toast';
import {
  MapPin,
  Search,
  Loader2,
  AlertCircle,
  FileText,
  Send,
  LogIn,
} from 'lucide-vue-next';

const props = withDefaults(
  defineProps<{
    open: boolean;
    initialData?: { title?: string; description?: string };
  }>(),
  {
    open: false,
    initialData: () => ({ title: '', description: '' }),
  }
);

const emit = defineEmits<{
  (e: 'update:open', val: boolean): void;
  (e: 'created', report: any): void;
  (e: 'require-auth', tab: 'login' | 'register'): void;
}>();

const { toast } = useToast();

const isSubmitting = ref(false);
const isLoadingCep = ref(false);
const cepError = ref('');

const title = ref(props.initialData?.title || '');
const description = ref(props.initialData?.description || '');
const category = ref<string>('ods_09');

const cep = ref('');
const logradouro = ref('');
const numero = ref('');
const complemento = ref('');
const bairro = ref('Recanto dos Fernandes');
const cidade = ref('Pouso Alegre');
const uf = ref('MG');

watch(
  () => props.initialData,
  (val) => {
    if (val) {
      if (val.title) title.value = val.title;
      if (val.description) description.value = val.description;
    }
  },
  { deep: true, immediate: true }
);

const categories = [
  { id: 'ods_09', label: 'ODS 09: Infraestrutura & Vias', desc: 'Buracos, calçadas, pontes', color: 'bg-orange-50 text-orange-700 border-orange-200' },
  { id: 'ods_06', label: 'ODS 06: Água & Saneamento', desc: 'Vazamentos, falta de abastecimento', color: 'bg-sky-50 text-sky-700 border-sky-200' },
  { id: 'ods_03', label: 'ODS 03: Saúde & Bem-estar', desc: 'Lixo acumulado, esgoto a céu aberto', color: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
  { id: 'ods_11', label: 'ODS 11: Cidades Sustentáveis', desc: 'Iluminação, praças, áreas de risco', color: 'bg-amber-50 text-amber-700 border-amber-200' },
  { id: 'other', label: 'Outros Problemas Urbanos', desc: 'Demandas gerais de zeladoria', color: 'bg-slate-50 text-slate-700 border-slate-200' },
];

function formatCep(value: string) {
  const digits = value.replace(/\D/g, '').slice(0, 8);
  if (digits.length > 5) {
    return `${digits.slice(0, 5)}-${digits.slice(5)}`;
  }
  return digits;
}

async function handleSearchCep() {
  const cleanCep = cep.value.replace(/\D/g, '');
  if (cleanCep.length !== 8) {
    cepError.value = 'Informe um CEP válido com 8 dígitos.';
    return;
  }

  cepError.value = '';
  isLoadingCep.value = true;

  try {
    const res = await fetch(`/api/cep/${cleanCep}`);
    if (!res.ok) {
      throw new Error('CEP não encontrado');
    }
    const data = await res.json();
    if (data.logradouro) logradouro.value = data.logradouro;
    if (data.bairro) bairro.value = data.bairro;
    if (data.cidade) cidade.value = data.cidade;
    if (data.uf) uf.value = data.uf;

    toast({
      title: 'Endereço localizado!',
      description: `${data.bairro || 'Bairro identificado'}, ${data.cidade || 'Pouso Alegre'} - ${data.uf || 'MG'}`,
      variant: 'default',
    });
  } catch (err) {
    cepError.value = 'Não foi possível preencher automaticamente. Complete manualmente abaixo.';
  } finally {
    isLoadingCep.value = false;
  }
}

function onCepInput(e: Event) {
  const target = e.target as HTMLInputElement;
  const raw = target.value;
  cep.value = formatCep(raw);

  const cleanDigits = raw.replace(/\D/g, '');
  if (cleanDigits.length === 8 && !isLoadingCep.value) {
    handleSearchCep();
  }
}

async function handleSubmit() {
  if (title.value.trim().length < 5) {
    toast({
      title: 'Título muito curto',
      description: 'Informe um título de no mínimo 5 caracteres.',
      variant: 'destructive',
    });
    return;
  }

  if (description.value.trim().length < 10) {
    toast({
      title: 'Descrição muito curta',
      description: 'Descreva o problema com no mínimo 10 caracteres.',
      variant: 'destructive',
    });
    return;
  }

  if (!bairro.value.trim() || !logradouro.value.trim() || !numero.value.trim()) {
    toast({
      title: 'Endereço incompleto',
      description: 'Preencha logradouro, número e bairro do local da ocorrência.',
      variant: 'destructive',
    });
    return;
  }

  isSubmitting.value = true;

  try {
    const payload = {
      title: title.value.trim(),
      description: description.value.trim(),
      category: category.value,
      address: {
        cep: cep.value.replace(/\D/g, '') || '37550000',
        logradouro: logradouro.value.trim(),
        numero: numero.value.trim(),
        complemento: complemento.value.trim() || null,
        bairro: bairro.value.trim(),
        cidade: cidade.value.trim() || 'Pouso Alegre',
        uf: uf.value.trim().toUpperCase() || 'MG',
      },
    };

    const res = await fetch('/api/reports', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify(payload),
    });

    if (res.status === 401) {
      toast({
        title: 'Login Necessário',
        description: 'Você precisa estar conectado como morador para publicar relatos. Seus dados foram preservados.',
        variant: 'destructive',
      });
      emit('require-auth', 'login');
      return;
    }

    if (!res.ok) {
      const errData = await res.json();
      throw new Error(errData.message || 'Falha ao registrar ocorrência.');
    }

    const created = await res.json();

    toast({
      title: 'Relato criado com sucesso!',
      description: 'Sua demanda de infraestrutura foi publicada e está disponível para a comunidade.',
      variant: 'default',
    });

    emit('created', created.data);
    emit('update:open', false);
    resetForm();
  } catch (err: any) {
    toast({
      title: 'Erro ao enviar relato',
      description: err.message || 'Verifique os dados informados.',
      variant: 'destructive',
    });
  } finally {
    isSubmitting.value = false;
  }
}

function resetForm() {
  title.value = '';
  description.value = '';
  category.value = 'ods_09';
  cep.value = '';
  logradouro.value = '';
  numero.value = '';
  complemento.value = '';
  bairro.value = 'Recanto dos Fernandes';
}
</script>

<template>
  <Dialog :open="open" @update:open="emit('update:open', $event)">
    <DialogContent class="sm:max-w-2xl max-h-[90vh] overflow-y-auto">
      <DialogHeader>
        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary w-fit mb-2">
          <FileText class="w-3.5 h-3.5" />
          <span>Novo Relato de Infraestrutura</span>
        </div>
        <DialogTitle class="text-xl sm:text-2xl font-bold text-slate-900">
          Registrar Demanda do Bairro
        </DialogTitle>
        <DialogDescription class="text-xs sm:text-sm text-slate-500">
          Informe os detalhes da ocorrência. Seu relato será visível publicamente para todos os vizinhos.
        </DialogDescription>
      </DialogHeader>

      <form @submit.prevent="handleSubmit" class="space-y-5 py-2">
        <!-- Title -->
        <div class="space-y-1.5">
          <label class="text-xs sm:text-sm font-semibold text-slate-800">
            Título da Demanda <span class="text-rose-500">*</span>
          </label>
          <Input
            v-model="title"
            placeholder="Ex.: Buraco perigoso na esquina com a via principal"
            maxlength="100"
            required
          />
          <div class="flex justify-between text-[11px] text-slate-400">
            <span>Seja direto e objetivo.</span>
            <span>{{ title.length }}/100</span>
          </div>
        </div>

        <!-- Category (ODS) -->
        <div class="space-y-2">
          <label class="text-xs sm:text-sm font-semibold text-slate-800">
            Categoria ODS (Agenda 2030 da ONU) <span class="text-rose-500">*</span>
          </label>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <div
              v-for="cat in categories"
              :key="cat.id"
              @click="category = cat.id"
              class="p-2.5 rounded-lg border cursor-pointer transition-all flex flex-col justify-between"
              :class="category === cat.id ? 'border-primary bg-primary/5 ring-1 ring-primary' : 'border-slate-200 hover:border-slate-300 bg-white'"
            >
              <div class="text-xs font-bold text-slate-900">{{ cat.label }}</div>
              <div class="text-[11px] text-slate-500 mt-0.5">{{ cat.desc }}</div>
            </div>
          </div>
        </div>

        <!-- Description -->
        <div class="space-y-1.5">
          <label class="text-xs sm:text-sm font-semibold text-slate-800">
            Descrição Detalhada <span class="text-rose-500">*</span>
          </label>
          <Textarea
            v-model="description"
            rows="3"
            placeholder="Descreva a gravidade do problema, riscos a pedestres ou motoristas e há quanto tempo a situação ocorre..."
            maxlength="2000"
            required
          />
          <div class="flex justify-between text-[11px] text-slate-400">
            <span>Mínimo 10 caracteres.</span>
            <span>{{ description.length }}/2000</span>
          </div>
        </div>

        <!-- Location (Address via OpenCEP) -->
        <div class="space-y-3 p-4 rounded-xl border border-slate-200 bg-slate-50/60">
          <div class="flex items-center justify-between">
            <div class="flex items-center gap-1.5 text-xs font-bold text-slate-800">
              <MapPin class="w-4 h-4 text-primary" />
              <span>Localização da Ocorrência</span>
            </div>
            <span class="text-[11px] text-slate-500">Pouso Alegre - MG</span>
          </div>

          <!-- CEP Lookup with smooth mask -->
          <div class="flex gap-2 items-start">
            <div class="flex-1 space-y-1">
              <Input
                :model-value="cep"
                @input="onCepInput"
                placeholder="00000-000"
                maxlength="9"
              />
              <p v-if="cepError" class="text-[11px] text-rose-500">{{ cepError }}</p>
            </div>
            <Button
              type="button"
              variant="outline"
              size="sm"
              :disabled="isLoadingCep"
              @click="handleSearchCep"
              class="shrink-0 text-xs"
            >
              <Loader2 v-if="isLoadingCep" class="w-3.5 h-3.5 animate-spin mr-1" />
              <Search v-else class="w-3.5 h-3.5 mr-1" />
              Buscar CEP
            </Button>
          </div>

          <!-- Address Fields -->
          <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
            <div class="sm:col-span-8">
              <Input v-model="logradouro" placeholder="Logradouro / Rua" required />
            </div>
            <div class="sm:col-span-4">
              <Input v-model="numero" placeholder="Número / Marco" required />
            </div>
            <div class="sm:col-span-6">
              <Input v-model="bairro" placeholder="Bairro" required />
            </div>
            <div class="sm:col-span-6">
              <Input v-model="complemento" placeholder="Ponto de referência (opcional)" />
            </div>
          </div>
        </div>

        <DialogFooter class="flex flex-col-reverse sm:flex-row gap-2 pt-2">
          <Button
            type="button"
            variant="outline"
            @click="emit('update:open', false)"
            :disabled="isSubmitting"
          >
            Cancelar
          </Button>
          <Button
            type="submit"
            :disabled="isSubmitting"
            class="bg-primary hover:bg-primary/90 text-white font-semibold"
          >
            <Loader2 v-if="isSubmitting" class="w-4 h-4 animate-spin mr-2" />
            <Send v-else class="w-4 h-4 mr-2" />
            Publicar Relato
          </Button>
        </DialogFooter>
      </form>
    </DialogContent>
  </Dialog>
</template>
