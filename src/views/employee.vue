<template>
  <div class="container mt-4">
    <h2 class="mb-3">ตารางพนักงาน</h2>

    <!-- 🔹 ปุ่มเพิ่ม -->
    <div class="d-flex justify-content-between align-items-center mb-3">
      <button class="btn btn-primary" @click="openAddModal">เพิ่มพนักงาน</button>
    </div>

    <!-- ตารางพนักงาน -->
    <table class="table table-bordered table-striped">
      <thead class="table-primary">
        <tr>
          <th class="text-center">รูปภาพ</th>
          <th class="text-center">รหัสพนักงาน</th>
          <th>ชื่อ</th>
          <th>นามสกุล</th>
          <th>ที่อยู่</th>
          <th class="text-center">เบอร์โทรศัพท์</th>
          <th class="text-center">การจัดการ</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="employee in paginatedEmployees" :key="employee.emp_id">
          <td class="text-center">
            <img
              v-if="employee.image"
              :src="'http://localhost/final_67700660/api.php/uploads/' + employee.image"
              width="80"
              height="80"
              class="rounded-circle"
              alt="รูปพนักงาน"
              @error="handleImageError"
            />
            <span v-else class="text-muted">ไม่มีรูป</span>
          </td>
          <td class="text-center">{{ formatEmpId(employee.emp_id) }}</td>
          <td>{{ employee.first_name }}</td>
          <td>{{ employee.last_name }}</td>
          <td>{{ employee.address || '-' }}</td>
          <td class="text-center">{{ employee.phone || '-' }}</td>
          <td class="text-center">
            <button class="btn btn-warning btn-sm me-2" @click="openEditModal(employee)">
              <i class="bi bi-pencil-square"></i> แก้ไข
            </button>
            <button class="btn btn-danger btn-sm" @click="deleteEmployee(employee.emp_id)">
              <i class="bi bi-trash3"></i> ลบ
            </button>
          </td>
        </tr>
      </tbody>
    </table>

    <!-- แสดงโหลด -->
    <div v-if="loading" class="text-center"><p>กำลังโหลดข้อมูล...</p></div>
    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <!-- Pagination -->
    <nav v-if="totalPages > 1" class="mt-3">
      <ul class="pagination justify-content-center">
        <li class="page-item" :class="{ disabled: currentPage === 1 }">
          <button class="page-link" @click="prevPage">ก่อนหน้า</button>
        </li>

        <li
          class="page-item"
          v-for="page in totalPages"
          :key="page"
          :class="{ active: currentPage === page }"
        >
          <button class="page-link" @click="goToPage(page)">{{ page }}</button>
        </li>

        <li class="page-item" :class="{ disabled: currentPage === totalPages }">
          <button class="page-link" @click="nextPage">ถัดไป</button>
        </li>
      </ul>
    </nav>

    <!-- Modal เพิ่ม/แก้ไข -->
    <div class="modal fade" id="editModal" tabindex="-1">
      <div class="modal-dialog modal-md">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ isEditMode ? "แก้ไขพนักงาน" : "เพิ่มพนักงานใหม่" }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>

          <div class="modal-body">
            <input type="hidden" v-model="editForm.emp_id" /> <!-- ⭐ สำคัญมาก -->

            <div class="mb-3">
              <label class="form-label">ชื่อ</label>
              <input v-model="editForm.first_name" type="text" class="form-control" />
            </div>

            <div class="mb-3">
              <label class="form-label">นามสกุล</label>
              <input v-model="editForm.last_name" type="text" class="form-control" />
            </div>

            <div class="mb-3">
              <label class="form-label">ที่อยู่</label>
              <textarea v-model="editForm.address" class="form-control" rows="3"></textarea>
            </div>

            <div class="mb-3">
              <label class="form-label">เบอร์โทรศัพท์</label>
              <input v-model="editForm.phone" type="text" class="form-control" />
            </div>

            <div class="mb-3">
              <label class="form-label">รูปภาพ</label>
              <input type="file" @change="handleFileUpload" class="form-control" accept="image/*" />

              <div v-if="isEditMode && editForm.image">
                <p class="mt-2">รูปเดิม:</p>

                <!-- ⭐ แก้ path ให้ตรงกับหน้า table -->
                <img
                  :src="'http://localhost/final_67700660/api.php/uploads/' + editForm.image"
                  width="100"
                  height="100"
                  class="rounded-circle"
                  alt="รูปพนักงานเดิม"
                  @error="handleImageError"
                />
              </div>
            </div>

            <button @click="saveEmployee" class="btn btn-success w-100">
              {{ isEditMode ? "บันทึกการแก้ไข" : "บันทึกพนักงานใหม่" }}
            </button>
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script>
import { ref, onMounted, computed, watch } from "vue";

export default {
  name: "EmployeeList",
  setup() {
    const employees = ref([]);
    const loading = ref(true);
    const error = ref(null);
    const isEditMode = ref(false);

    const editForm = ref({
      emp_id: null,
      first_name: "",
      last_name: "",
      address: "",
      phone: "",
      image: ""
    });

    const newImageFile = ref(null);
    let modalInstance = null;

    // Pagination
    const currentPage = ref(1);
    const itemsPerPage = ref(5);

    const formatEmpId = (id) => String(id).padStart(8, "0");

    const totalPages = computed(() =>
      Math.ceil(employees.value.length / itemsPerPage.value)
    );

    const paginatedEmployees = computed(() => {
      const start = (currentPage.value - 1) * itemsPerPage.value;
      return employees.value.slice(start, start + itemsPerPage.value);
    });

    watch(itemsPerPage, () => (currentPage.value = 1));

    // ดึงข้อมูลพนักงาน
    const fetchEmployees = async () => {
      try {
        const res = await fetch("http://localhost/final_67700660/api.php/emloyee.php");
        const data = await res.json();
        employees.value = data.success ? data.data : [];
      } catch (err) {
        error.value = err.message;
      } finally {
        loading.value = false;
      }
    };

    // เปิด modal เพิ่ม
    const openAddModal = () => {
      isEditMode.value = false;

      editForm.value = {
        emp_id: null,
        first_name: "",
        last_name: "",
        address: "",
        phone: "",
        image: ""
      };

      newImageFile.value = null;

      const modalEl = document.getElementById("editModal");
      modalInstance = new window.bootstrap.Modal(modalEl);
      modalInstance.show();

      modalEl.querySelector('input[type="file"]').value = "";
    };

    // เปิด modal แก้ไข
    const openEditModal = (employee) => {
      isEditMode.value = true;

      // ⭐ สำคัญมาก! Deep Copy ป้องกันแก้ไขแล้วโดนหลายแถว
      editForm.value = JSON.parse(JSON.stringify(employee));

      newImageFile.value = null;

      const modalEl = document.getElementById("editModal");
      modalInstance = new window.bootstrap.Modal(modalEl);
      modalInstance.show();

      modalEl.querySelector('input[type="file"]').value = "";
    };

    // อัปโหลดรูปใหม่
    const handleFileUpload = (event) => {
      newImageFile.value = event.target.files[0];
    };

    // บันทึกข้อมูล
    const saveEmployee = async () => {
      const formData = new FormData();
      formData.append("action", isEditMode.value ? "update" : "add");

      if (isEditMode.value) formData.append("emp_id", editForm.value.emp_id);

      formData.append("first_name", editForm.value.first_name);
      formData.append("last_name", editForm.value.last_name);
      formData.append("address", editForm.value.address);
      formData.append("phone", editForm.value.phone);

      if (newImageFile.value) formData.append("image", newImageFile.value);

      try {
        const res = await fetch("http://localhost/final_67700660/api.php/emloyee.php", {
          method: "POST",
          body: formData
        });
        const result = await res.json();

        if (result.success) {
          alert(result.message);
          fetchEmployees();
          modalInstance.hide();
        } else {
          alert(result.message || result.error);
        }
      } catch (err) {
        alert("เกิดข้อผิดพลาด: " + err.message);
      }
    };

    // ลบพนักงาน
    const deleteEmployee = async (id) => {
      if (!confirm("คุณแน่ใจหรือไม่ที่จะลบพนักงานคนนี้?")) return;

      const formData = new FormData();
      formData.append("action", "delete");
      formData.append("emp_id", id);

      try {
        const res = await fetch("http://localhost/final_67700660/api.php/emloyee.php", {
          method: "POST",
          body: formData
        });
        const result = await res.json();

        if (result.success) {
          alert(result.message);
          fetchEmployees();
        } else {
          alert(result.message || result.error);
        }
      } catch (err) {
        alert("เกิดข้อผิดพลาด: " + err.message);
      }
    };

    const handleImageError = (event) => {
      event.target.src = "https://via.placeholder.com/100?text=No+Image";
    };

    onMounted(fetchEmployees);

    return {
      employees,
      loading,
      error,
      editForm,
      isEditMode,
      formatEmpId,
      openAddModal,
      openEditModal,
      handleFileUpload,
      saveEmployee,
      deleteEmployee,
      handleImageError,
      currentPage,
      totalPages,
      paginatedEmployees,
      itemsPerPage,
      nextPage() {
        if (currentPage.value < totalPages.value) currentPage.value++;
      },
      prevPage() {
        if (currentPage.value > 1) currentPage.value--;
      },
      goToPage(page) {
        currentPage.value = page;
      }
    };
  }
};
</script>

<style scoped>
.rounded-circle {
  object-fit: cover;
}
</style>
