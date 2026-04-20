<template>
  <div class="task-manager-dashboard">
    <div class="header-banner">
      <h2>Mis Tareas de Trabajo</h2>
      <div style="display:flex; gap:10px;">
        <button v-if="isAdmin" @click="openExportForm" class="btn btn-secondary">📊 Exportar Reporte</button>
        <button @click="openCreateForm" class="btn btn-primary">+ Nueva Tarea</button>
      </div>
    </div>

    <!-- Barra de Filtros y Búsqueda -->
    <div class="toolbar">
      <div class="filter-group">
        <label>Buscar Título/Descripción:</label>
        <input type="search" v-model="filters.query" @keyup.enter="fetchTasks" placeholder="Escribe y presiona Enter..." class="form-input">
      </div>

      <div class="filter-group">
        <label>Estado:</label>
        <select v-model="filters.status" @change="fetchTasks">
          <option value="">Todos</option>
          <option value="pendiente">Pendiente</option>
          <option value="en-progreso">En Progreso</option>
          <option value="completada">Completada</option>
        </select>
      </div>

      <div class="filter-group">
        <label>Prioridad:</label>
        <select v-model="filters.priority" @change="fetchTasks">
          <option value="">Todas</option>
          <option value="alta">Alta</option>
          <option value="media">Media</option>
          <option value="baja">Baja</option>
        </select>
      </div>

      <div class="filter-group">
        <label>Ordenar Por:</label>
        <select v-model="orderConfig.field" @change="fetchTasks">
          <option value="createdAt">Fecha de Creación</option>
          <option value="dueDate">Fecha de Vencimiento</option>
          <option value="priority">Prioridad</option>
          <option value="status">Estado</option>
        </select>
      </div>

      <div class="filter-group">
        <label>Dirección:</label>
        <select v-model="orderConfig.direction" @change="fetchTasks">
          <option value="DESC">Más Recientes primero (o Z-A)</option>
          <option value="ASC">Más Antiguos primero (o A-Z)</option>
        </select>
      </div>
    </div>

    <!-- Lista Principal de Tareas -->
    <div v-if="tasks.length === 0" class="empty-state">No hay tareas que coincidan con estos criterios.</div>
    <div v-else class="task-grid">
      <!-- Usaremos un layout de Flex/Grid en vez de tabla monótona para verse espectacular -->
      <div v-for="task in tasks" :key="task.id" :id="'task-' + task.id" class="task-card">
        <div class="task-header">
          <h3>{{ task.title }}</h3>
          <div class="badges">
            <span :class="'badge ' + task.priority">{{ task.priority }}</span>
            <span :class="'badge ' + task.status.replace(' ', '-')">{{ task.status }}</span>
          </div>
        </div>
        
        <p class="task-desc">{{ task.description || 'Sin descripción' }}</p>
        
        <div class="task-meta">
          <small>📅 Creación: {{ new Date(task.createdAt).toLocaleDateString() }}</small>
          <small v-if="task.updatedAt !== task.createdAt">✏️ Modificado: {{ new Date(task.updatedAt).toLocaleDateString() }}</small>
          <small v-if="task.dueDate" class="due">⏰ Vence: {{ new Date(task.dueDate).toLocaleDateString() }}</small>
        </div>

        <div class="task-tags" v-if="task.tags && task.tags.length > 0">
           <span v-for="tag in task.tags" :key="tag" class="tag-pill">#{{ tag }}</span>
        </div>

        <div class="task-actions">
          <button @click="openEditForm(task)" class="btn btn-secondary btn-sm">Editar</button>
          <button @click="deleteTask(task.id)" class="btn btn-danger btn-sm">Eliminar</button>
        </div>
      </div>
    </div>

    <!-- Modal Formulario Rápido (JQuery) -->
    <div id="quickForm" class="modal-overlay" style="display:none;">
      <div class="modal-content">
          <h3>{{ isEditing ? 'Editar Tarea' : 'Crear Nueva Tarea' }}</h3>
          <form @submit.prevent="submitForm">
              <div class="form-row">
                <input type="text" v-model="currentTask.title" placeholder="Título *" required class="form-input">
              </div>
              
              <div class="form-row">
                <textarea v-model="currentTask.description" placeholder="Descripción" class="form-input" rows="3"></textarea>
              </div>

              <div class="form-row flex-row">
                <div class="half">
                  <label>Estado</label>
                  <select v-model="currentTask.status" class="form-input">
                    <option value="pendiente">Pendiente</option>
                    <option value="en progreso">En Progreso</option>
                    <option value="completada">Completada</option>
                  </select>
                </div>
                <div class="half">
                  <label>Prioridad</label>
                  <select v-model="currentTask.priority" class="form-input">
                    <option value="baja">Baja</option>
                    <option value="media">Media</option>
                    <option value="alta">Alta</option>
                  </select>
                </div>
              </div>

              <div class="form-row flex-row">
                <div class="half">
                  <label>Vencimiento (Opcional)</label>
                  <input type="date" v-model="currentTask.dueDate" class="form-input">
                </div>
                <div class="half">
                  <label>Etiquetas (Seperar con comas)</label>
                  <input type="text" v-model="rawTags" placeholder="ej. urgente, oficina" class="form-input">
                </div>
              </div>

              <!-- Selector Exclusivo para Jefes/Admins -->
              <div class="form-row" v-if="isAdmin">
                <label>Delegar / Asignar A:</label>
                <select v-model="currentTask.assignedTo" class="form-input">
                  <option :value="currentUser.id">Asignármela a mí mismo ({{ currentUser.email }})</option>
                  <option v-for="user in companyUsers" :key="user.id" :value="user.id">
                    {{ user.email }}
                  </option>
                </select>
              </div>

              <div class="form-actions">
                <button type="submit" class="btn btn-primary">{{ isEditing ? 'Actualizar' : 'Guardar' }}</button>
                <button type="button" @click="closeForm" class="btn btn-secondary">Cancelar</button>
              </div>
          </form>
      </div>
    </div>

    <!-- Modal de Exportación (Admins) -->
    <div id="exportForm" class="modal-overlay" style="display:none;">
      <div class="modal-content">
          <h3>Descargar Reporte</h3>
          <form @submit.prevent="downloadReport">
              <div class="form-row flex-row">
                <div class="half">
                  <label>Desde:</label>
                  <input type="date" v-model="reportConfig.startDate" class="form-input">
                </div>
                <div class="half">
                  <label>Hasta:</label>
                  <input type="date" v-model="reportConfig.endDate" class="form-input">
                </div>
              </div>
              <div class="form-row">
                  <label>Filtrar por:</label>
                  <select v-model="reportConfig.filterType" @change="reportConfig.filterValue = ''" class="form-input">
                    <option value="todos">Todas las Tareas</option>
                    <option value="status">Estado (Pendiente / Completada)</option>
                    <option value="priority">Prioridad</option>
                    <option v-if="isAdmin" value="user">Usuario Asignado</option>
                  </select>
              </div>
              <div class="form-row" v-if="reportConfig.filterType === 'status'">
                  <label>Seleccionar Estado:</label>
                  <select v-model="reportConfig.filterValue" class="form-input" required>
                    <option value="" disabled>Selecciona un estado...</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="en progreso">En Progreso</option>
                    <option value="completada">Completada</option>
                  </select>
              </div>
              <div class="form-row" v-if="reportConfig.filterType === 'priority'">
                  <label>Seleccionar Prioridad:</label>
                  <select v-model="reportConfig.filterValue" class="form-input" required>
                    <option value="" disabled>Selecciona una prioridad...</option>
                    <option value="baja">Baja</option>
                    <option value="media">Media</option>
                    <option value="alta">Alta</option>
                  </select>
              </div>
              <div class="form-row" v-if="reportConfig.filterType === 'user' && isAdmin">
                  <label>Seleccionar Usuario:</label>
                  <select v-model="reportConfig.filterValue" class="form-input" required>
                    <option value="" disabled>Selecciona un usuario...</option>
                    <option v-for="user in companyUsers" :key="user.id" :value="user.id">{{ user.email }}</option>
                  </select>
              </div>
              <div class="form-row">
                  <label>Formato:</label>
                  <select v-model="reportConfig.format" class="form-input">
                    <option value="pdf">Documento PDF</option>
                    <option value="csv">Archivo Excel (CSV)</option>
                  </select>
              </div>
              <div class="form-actions">
                <button type="submit" class="btn btn-primary">Descargar Documento</button>
                <button type="button" @click="closeExport" class="btn btn-secondary">Cancelar</button>
              </div>
          </form>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import $ from 'jquery';

const tasks = ref([]);
const router = useRouter();

// Interceptor de Renovacion Automatica (Refresh Token Wrapper)
const fetchWithAuth = async (url, options = {}) => {
    let token = localStorage.getItem('token');
    if (!options.headers) options.headers = {};
    if (token) {
        options.headers['Authorization'] = `Bearer ${token}`;
    }

    let response = await fetch(url, options);

    // Si el tokenBearer expira (401), intentar recargarlo con refresh_token
    if (response.status === 401) {
        const refreshToken = localStorage.getItem('refresh_token');
        if (!refreshToken) {
            localStorage.removeItem('token');
            router.push('/login');
            return response;
        }

        const refreshResponse = await fetch('/api/auth/refresh', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ refresh_token: refreshToken })
        });

        if (refreshResponse.ok) {
            // Recarga de sesión exitosa
            const data = await refreshResponse.json();
            localStorage.setItem('token', data.token);
            if (data.refresh_token) {
                localStorage.setItem('refresh_token', data.refresh_token);
            }
            
            // Reintentar originalmente con la nueva llave
            options.headers['Authorization'] = `Bearer ${data.token}`;
            response = await fetch(url, options);
        } else {
            // El Refresh token expiro
            localStorage.removeItem('token');
            localStorage.removeItem('refresh_token');
            router.push('/login');
        }
    }
    return response;
};

// Herramientas de Filtro y Ordenamiento
const filters = ref({ status: '', priority: '', query: '' });
const orderConfig = ref({ field: 'createdAt', direction: 'DESC' });

// Roles y Usuarios
const isAdmin = ref(false);
const currentUser = ref({});
const companyUsers = ref([]);

const isEditing = ref(false);
const currentTask = ref({ id: null, title: '', description: '', status: 'pendiente', priority: 'media', dueDate: '', assignedTo: null, tags: [] });
const rawTags = ref('');

const reportConfig = ref({ startDate: '', endDate: '', filterType: 'todos', filterValue: '', format: 'pdf' });

const fetchAuthProfile = async () => {
    try {
        const res = await fetchWithAuth('/api/auth/me');
        if (res.ok) {
            const data = await res.json();
            currentUser.value = data;
            isAdmin.value = data.isAdmin;
            if (isAdmin.value) {
                await fetchCompanyUsers();
            }
        }
    } catch (e) { console.error('auth error', e); }
};

const fetchCompanyUsers = async () => {
    try {
        const res = await fetchWithAuth('/api/users');
        if (res.ok) {
            companyUsers.value = await res.json();
        }
    } catch (e) { console.error('fetch users error', e); }
};

const fetchTasks = async () => {
    // Construir Querystrings Dinámicos para Symfony
    let queryParams = new URLSearchParams();
    if (filters.value.status) queryParams.append('filters[status]', filters.value.status);
    if (filters.value.priority) queryParams.append('filters[priority]', filters.value.priority);
    if (filters.value.query) queryParams.append('filters[query]', filters.value.query);
    
    // Anexar Parámetros de Ordenamiento Flexibles
    queryParams.append(`order[${orderConfig.value.field}]`, orderConfig.value.direction);

    try {
        const res = await fetchWithAuth(`/api/tasks?${queryParams.toString()}`);
        if(res.ok) {
            tasks.value = await res.json();
        }
    } catch (e) {
        console.error(e);
    }
};

const openCreateForm = () => {
    isEditing.value = false;
    currentTask.value = { id: null, title: '', description: '', status: 'pendiente', priority: 'media', dueDate: '', assignedTo: currentUser.value.id || null, tags: [] };
    rawTags.value = '';
    $('#quickForm').fadeIn(300);
};

const openEditForm = (task) => {
    isEditing.value = true;
    
    // Tratamos de mapear assignedTo desde el string devuelto a un ID
    let mappedAssignedTo = currentUser.value.id;
    if (task.assignedTo) {
         const foundUser = companyUsers.value.find(u => u.email === task.assignedTo);
         if (foundUser) mappedAssignedTo = foundUser.id;
    }

    currentTask.value = { 
        id: task.id, 
        title: task.title, 
        description: task.description, 
        status: task.status, 
        priority: task.priority,
        // Convertir ISO datetime simple de sf a Date de input HTML
        dueDate: task.dueDate ? task.dueDate.split('T')[0] : '',
        assignedTo: mappedAssignedTo,
        tags: task.tags || []
    };
    rawTags.value = currentTask.value.tags.join(', ');
    $('#quickForm').fadeIn(300);
};

const closeForm = () => {
    $('#quickForm').fadeOut(200);
};

const submitForm = async () => {
    const method = isEditing.value ? 'PUT' : 'POST';
    const endpoint = isEditing.value ? `/api/tasks/${currentTask.value.id}` : '/api/tasks';

    // Formatear payload
    const payload = {
        title: currentTask.value.title,
        description: currentTask.value.description,
        status: currentTask.value.status,
        priority: currentTask.value.priority,
        dueDate: currentTask.value.dueDate ? currentTask.value.dueDate + " 00:00:00" : null, // Compatibilidad Type DateTime Symfony
        assignedTo: currentTask.value.assignedTo,
        tags: rawTags.value ? rawTags.value.split(',').map(t => t.trim()).filter(t => t) : []
    };

    try {
        const res = await fetchWithAuth(endpoint, {
            method: method,
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        
        if (res.ok) {
            closeForm();
            await fetchTasks();
        } else {
            const errData = await res.json();
            console.error('Validation error', errData);
            alert('Error de validación: ' + (errData.errors ? errData.errors.join(', ') : JSON.stringify(errData)));
        }
    } catch (e) { console.error(e); }
};

const deleteTask = async (id) => {
    if(!confirm('¿Estás seguro de que deseas eliminar permanentemente esta tarea?')) return;
    
    $(`#task-${id}`).slideUp(300, async () => {
        try {
            await fetchWithAuth(`/api/tasks/${id}`, {
                method: 'DELETE'
            });
            await fetchTasks();
        } catch (e) { console.error(e); }
    });
};

const openExportForm = () => { $('#exportForm').fadeIn(300); };
const closeExport = () => { $('#exportForm').fadeOut(200); };

const downloadReport = async () => {
    let q = new URLSearchParams();
    q.append('format', reportConfig.value.format);
    if(reportConfig.value.startDate) q.append('filters[startDate]', reportConfig.value.startDate);
    if(reportConfig.value.endDate) q.append('filters[endDate]', reportConfig.value.endDate);
    
    if(reportConfig.value.filterType !== 'todos' && reportConfig.value.filterValue) {
        q.append(`filters[${reportConfig.value.filterType}]`, reportConfig.value.filterValue);
    }

    try {
        const res = await fetchWithAuth('/api/reports/download?' + q.toString());
        
        if (!res.ok) {
           alert('Error al descargar el reporte o no hay datos.');
           return;
        }

        // Descarga segura del binario protegida por JWT
        const blob = await res.blob();
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `reporte_${new Date().getTime()}.${reportConfig.value.format}`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        closeExport();
    } catch(e) { console.error(e); }
};

onMounted(async () => {
    await fetchAuthProfile();
    await fetchTasks();
});
</script>

<style scoped>
.task-manager-dashboard { font-family: 'Inter', sans-serif; }
.header-banner { display: flex; justify-content: space-between; align-items: center; background: #283593; color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;}
.toolbar { display: flex; gap: 20px; background: #e8eaf6; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
.filter-group { display: flex; flex-direction: column; }
.filter-group label { font-size: 0.85em; font-weight: bold; color: #3f51b5; margin-bottom: 5px;}
.filter-group select { padding: 8px; border: 1px solid #c5cae9; border-radius: 4px; background: white;}

.task-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
.task-card { background: white; border: 1px solid #e0e0e0; border-radius: 8px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); transition: transform 0.2s;}
.task-card:hover { transform: translateY(-5px); box-shadow: 0 8px 15px rgba(0,0,0,0.1); }
.task-header { display: flex; justify-content: space-between; align-items: flex-start;}
.task-header h3 { margin: 0 0 10px 0; color: #333; font-size: 1.2em;}
.task-desc { color: #666; font-size: 0.9em; margin-bottom: 15px; line-height: 1.4;}
.task-meta { display: flex; flex-direction: column; gap: 5px; color: #9e9e9e; margin-bottom: 20px;}
.due { color: #d32f2f; font-weight: bold; }

.task-actions { display: flex; gap: 10px; border-top: 1px solid #eee; padding-top: 15px;}

.badge { padding: 4px 10px; border-radius: 12px; font-size: 0.75em; color: white; text-transform: uppercase; font-weight: bold; }
.alta { background: #f44336; }
.media { background: #ff9800; }
.baja { background: #4caf50; }
.pendiente { background: #757575; }
.en-progreso { background: #03a9f4; }
.completada { background: #4caf50; }

.task-tags { margin-bottom: 20px; display: flex; flex-wrap: wrap; gap: 5px; }
.tag-pill { background: #e8eaf6; color: #3f51b5; font-size: 0.75em; padding: 3px 8px; border-radius: 4px; font-weight: bold; border: 1px solid #c5cae9;}

.btn { cursor: pointer; padding: 10px 15px; border: none; border-radius: 6px; font-weight: bold; transition: background 0.2s; }
.btn-primary { background: #3f51b5; color: white; }
.btn-primary:hover { background: #303f9f; }
.btn-secondary { background: #e0e0e0; color: #333; }
.btn-danger { background: #ffebee; color: #d32f2f; }
.btn-sm { padding: 5px 10px; font-size: 0.85em; }

.empty-state { text-align: center; padding: 50px; background: white; border-radius: 8px; color: #9e9e9e; font-size: 1.2em;}

/* Modal Form Styles */
.modal-overlay { position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); display: flex; align-items: center; justify-content: center; z-index: 100;}
.modal-content { background: white; padding: 30px; border-radius: 10px; width: 100%; max-width: 500px; box-shadow: 0 20px 40px rgba(0,0,0,0.2);}
.form-row { margin-bottom: 15px; }
.flex-row { display: flex; gap: 15px; }
.half { width: 50%; }
.half label, .form-row label { display: block; font-size: 0.85em; font-weight: bold; color: #555; margin-bottom: 5px;}
.form-input { width: 100%; padding: 10px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 6px; font-family: inherit;}
.form-actions { display: flex; gap: 15px; margin-top: 25px;}
</style>
