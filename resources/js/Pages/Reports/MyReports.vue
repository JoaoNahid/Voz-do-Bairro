<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { Card, CardHeader, CardTitle, CardDescription, CardContent, CardFooter } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogDescription,
  DialogFooter,
} from '@/components/ui/dialog';
import { useToast } from '@/components/ui/toast';
import {
  FileText,
  MapPin,
  Calendar,
  ThumbsUp,
  CheckCircle2,
  Clock,
  XCircle,
  Edit2,
  Trash2,
  Loader2,
  PlusCircle,
  Inbox,
} from 'lucide-vue-next';
import type { ReportItem } from '@/Components/Reports/ReportCard.vue';

const emit = defineEmits<{
  (e: 'new-report'): void;
}>();

const { toast } = useToast();

const reports = ref<ReportItem[]>([]);
const isLoading = ref(false);

// Edit state
const isEditDialogOpen = ref(false);
const editingReport = ref<ReportItem | null>(null);
const editTitle = ref('');
const editDescription = ref('');
const editCategory = ref('ods_09');
const isUpdating = ref(false);

const categories = [
  { id: 'ods_09', label: 'ODS 09: Infraestrutura & Vias' },
  { id: 'ods_06', label: 'ODS 06: Água & Saneamento' },
  { id: 'ods_03', label: 'ODS 03: Saúde & Bem-estar' },
  { id: 'ods_11', label: 'ODS 11: Cidades Sustentáveis' },
  { id: 'other', label: 'Outros Problemas Urbanos' },
];

async function fetchMyReports() {
  isLoading.value = true;
  try {
    const res = await fetch('/api/reports/my-reports');
    if (res.ok) {
      const data = await res.json();
      reports.value = data.data || [];
    }
  } catch (err) {
    toast({
      title: 'Erro ao carregar seus relatos',
      description: 'Não foi possível listar suas demandas cadastradas.',
      variant: 'destructive',
    });
  } finally {
    isLoading.value = false;
  }
}

function handleOpenEdit(report: ReportItem) {
  if (report.status !== 'aberto') {
    toast({
      title: 'Ação não permitida',
      description: 'Apenas relatos abertos podem ser editados.',
      variant: 'destructive',
    });
    return;
  }

  editingReport.value = report;
  editTitle.value = report.title;
  editDescription.value = report.description;
  editCategory.value = report.category;
  isEditDialogOpen.value = true;
}

async function handleSaveEdit() {
  if (!editingReport.value) return;

  if (editTitle.value.trim().length < 5) {
    toast({
      title: 'Título inválido',
      description: 'O título deve ter no mínimo 5 caracteres.',
      variant: 'destructive',
    });
    return;
  }

  isUpdating.value = true;
  try {
    const res = await fetch(`/api/reports/${editingReport.value.id}`, {
      method: 'PUT',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
      },
      body: JSON.stringify({
        title: editTitle.value.trim(),
        description: editDescription.value.trim(),
        category: editCategory.value,
      }),
    });

    if (!res.ok) {
      const err = await res.json();
      throw new Error(err.message || 'Falha ao atualizar relato.');
    }

    toast({
      title: 'Relato atualizado com sucesso!',
      variant: 'default',
    });

    isEditDialogOpen.value = false;
    fetchMyReports();
  } catch (err: any) {
    toast({
      title: 'Erro ao atualizar',
      description: err.message,
      variant: 'destructive',
    });
  } finally {
    isUpdating.value = false;
  }
}

async function handleResolve(report: ReportItem) {
  if (!confirm(`Deseja marcar o relato "${report.title}" como resolvido? Esta ação confirma que a demanda foi sanada.`)) {
    return;
  }

  try {
    const res = await fetch(`/api/reports/${report.id}/resolve`, {
      method: 'PATCH',
      headers: {
        Accept: 'application/json',
      },
    });

    if (!res.ok) {
      const err = await res.json();
      throw new Error(err.message || 'Falha ao resolver relato.');
    }

    toast({
      title: 'Demanda marcada como resolvida!',
      description: 'Parabéns pela conquista comunitária no bairro!',
      variant: 'default',
    });

    fetchMyReports();
  } catch (err: any) {
    toast({
      title: 'Erro na resolução',
      description: err.message,
      variant: 'destructive',
    });
  }
}

async function handleCancel(report: ReportItem) {
  if (!confirm(`Tem certeza que deseja cancelar o relato "${report.title}"?`)) {
    return;
  }

  try {
    const res = await fetch(`/api/reports/${report.id}`, {
      method: 'DELETE',
      headers: {
        Accept: 'application/json',
      },
    });

    if (!res.ok) {
      const err = await res.json();
      throw new Error(err.message || 'Falha ao cancelar relato.');
    }

    toast({
      title: 'Relato cancelado.',
      variant: 'default',
    });

    fetchMyReports();
  } catch (err: any) {
    toast({
      title: 'Erro ao cancelar',
      description: err.message,
      variant: 'destructive',
    });
  }
}

function formatDate(dateStr: string) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleDateString('pt-BR', { day: '2-digit', month: 'short', year: 'numeric' });
}

onMounted(() => {
  fetchMyReports();
});
</script>

<template>
  <div class="py-8 sm:py-12 bg-slate-50 min-h-screen">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-6xl space-y-6">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-white p-6 rounded-2xl border border-slate-200">
        <div>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Minhas Demandas Cadastradas</h1>
          <p class="text-xs sm:text-sm text-slate-500 mt-1">
            Gerencie o ciclo de vida dos problemas urbanos que você reportou em Pouso Alegre.
          </p>
        </div>

        <Button @click="emit('new-report')" class="bg-primary hover:bg-primary/90 text-white">
          <PlusCircle class="w-4 h-4 mr-2" />
          Novo Relato
        </Button>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="py-20 flex flex-col items-center justify-center text-slate-400 gap-2">
        <Loader2 class="w-7 h-7 animate-spin text-primary" />
        <span class="text-xs sm:text-sm">Carregando suas demandas...</span>
      </div>

      <!-- Empty State -->
      <div v-else-if="reports.length === 0" class="bg-white rounded-2xl border border-slate-200 p-12 text-center max-w-md mx-auto space-y-4">
        <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
          <Inbox class="w-6 h-6" />
        </div>
        <div class="space-y-1">
          <h3 class="text-base font-bold text-slate-900">Você ainda não registrou nenhum relato</h3>
          <p class="text-xs text-slate-500">
            Contribua com a zeladoria de Pouso Alegre registrando o primeiro problema de infraestrutura do seu bairro.
          </p>
        </div>
        <Button @click="emit('new-report')" class="bg-primary hover:bg-primary/90 text-white text-xs">
          <PlusCircle class="w-4 h-4 mr-1.5" />
          Registrar Demanda Agora
        </Button>
      </div>

      <!-- Reports List -->
      <div v-else class="space-y-4">
        <Card
          v-for="rep in reports"
          :key="rep.id"
          class="border-slate-200 hover:border-slate-300 transition-all overflow-hidden"
        >
          <CardHeader class="p-5 pb-3">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
              <div class="flex items-center gap-2">
                <Badge variant="outline" class="text-xs font-semibold py-0.5 px-2 bg-slate-50">
                  {{ rep.category.toUpperCase() }}
                </Badge>
                <Badge
                  variant="outline"
                  class="text-xs font-medium py-0.5 px-2"
                  :class="rep.status === 'resolvido' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : (rep.status === 'cancelado' ? 'bg-slate-50 text-slate-500 border-slate-200' : 'bg-blue-50 text-blue-700 border-blue-200')"
                >
                  {{ rep.status === 'resolvido' ? 'Resolvido' : (rep.status === 'cancelado' ? 'Cancelado' : 'Aberto') }}
                </Badge>
              </div>

              <span class="text-[11px] text-slate-400">
                Registrado em {{ formatDate(rep.created_at) }}
              </span>
            </div>

            <CardTitle class="text-base sm:text-lg font-bold text-slate-900">
              {{ rep.title }}
            </CardTitle>
            <CardDescription class="text-xs sm:text-sm text-slate-600 line-clamp-2">
              {{ rep.description }}
            </CardDescription>
          </CardHeader>

          <CardContent class="px-5 py-2">
            <div class="flex items-center gap-1.5 text-xs text-slate-600">
              <MapPin class="w-3.5 h-3.5 text-slate-400 shrink-0" />
              <span>{{ rep.address?.bairro || 'Pouso Alegre' }}, {{ rep.address?.logradouro }} - Nº {{ rep.address?.numero }}</span>
            </div>
          </CardContent>

          <CardFooter class="p-5 pt-3 bg-slate-50/60 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1.5 text-xs text-slate-600 font-medium">
              <ThumbsUp class="w-3.5 h-3.5 text-primary" />
              <span>{{ rep.votes_count }} apoios da comunidade</span>
            </div>

            <!-- Actions (Only available if status is 'aberto') -->
            <div v-if="rep.status === 'aberto'" class="flex items-center gap-2">
              <Button
                variant="outline"
                size="sm"
                @click="handleOpenEdit(rep)"
                class="text-xs text-slate-700 hover:text-slate-900"
              >
                <Edit2 class="w-3.5 h-3.5 mr-1" />
                Editar
              </Button>

              <Button
                size="sm"
                @click="handleResolve(rep)"
                class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold"
              >
                <CheckCircle2 class="w-3.5 h-3.5 mr-1" />
                Marcar como Resolvido
              </Button>

              <Button
                variant="ghost"
                size="sm"
                @click="handleCancel(rep)"
                class="text-xs text-rose-600 hover:text-rose-700 hover:bg-rose-50"
              >
                <XCircle class="w-3.5 h-3.5 mr-1" />
                Cancelar
              </Button>
            </div>
            <div v-else class="text-xs text-slate-400 italic">
              Ciclo finalizado (edições desativadas).
            </div>
          </CardFooter>
        </Card>
      </div>
    </div>

    <!-- Edit Dialog -->
    <Dialog :open="isEditDialogOpen" @update:open="isEditDialogOpen = $event">
      <DialogContent class="sm:max-w-xl">
        <DialogHeader>
          <DialogTitle class="text-lg font-bold text-slate-900">Editar Demanda</DialogTitle>
          <DialogDescription class="text-xs text-slate-500">
            Atualize o título, descrição ou categoria do seu relato.
          </DialogDescription>
        </DialogHeader>

        <form @submit.prevent="handleSaveEdit" class="space-y-4 py-2">
          <div class="space-y-1">
            <label class="text-xs font-semibold text-slate-800">Título</label>
            <Input v-model="editTitle" maxlength="100" required />
          </div>

          <div class="space-y-1">
            <label class="text-xs font-semibold text-slate-800">Categoria ODS</label>
            <select
              v-model="editCategory"
              class="w-full text-xs bg-white border border-slate-200 rounded-md px-3 py-2 text-slate-800"
            >
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">
                {{ cat.label }}
              </option>
            </select>
          </div>

          <div class="space-y-1">
            <label class="text-xs font-semibold text-slate-800">Descrição</label>
            <Textarea v-model="editDescription" rows="4" maxlength="2000" required />
          </div>

          <DialogFooter class="flex gap-2 pt-2">
            <Button type="button" variant="outline" @click="isEditDialogOpen = false" :disabled="isUpdating">
              Cancelar
            </Button>
            <Button type="submit" :disabled="isUpdating" class="bg-primary text-white">
              <Loader2 v-if="isUpdating" class="w-3.5 h-3.5 animate-spin mr-1.5" />
              Salvar Alterações
            </Button>
          </DialogFooter>
        </form>
      </DialogContent>
    </Dialog>
  </div>
</template>
