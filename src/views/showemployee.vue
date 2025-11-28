<template>
  <div class="container mt-4">
    <h2 class="text-center mb-4">Employee List</h2>

    <div v-if="loading" class="text-center"><p>กำลังโหลดข้อมูล...</p></div>
    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <!-- Grid Card พนักงาน -->
    <div class="row g-4">
      <div 
        v-for="employee in paginatedEmployees" 
        :key="employee.emp_id"
        class="col-md-4"
      >
        <div class="card employee-card h-100">
          <div class="card-body text-center">
            <!-- รูปภาพพนักงาน -->
            <div class="employee-image-wrapper mb-3">
              <img
                v-if="employee.image"
                :src="'http://localhost/final_67700660/api.php/uploads/' + employee.image"
                class="employee-image"
                alt="รูปพนักงาน"
                @error="handleImageError"
              />
              <div v-else class="employee-image-placeholder">
                <i class="bi bi-person-circle" style="font-size: 120px; color: #ccc;"></i>
              </div>
            </div>

            <!-- ข้อมูลพนักงาน -->
            <h5 class="card-title mb-2">{{ employee.first_name }} {{ employee.last_name }}</h5>
            <p class="text-muted small mb-3">รหัส: {{ formatEmpId(employee.emp_id) }}</p>
            
            <div class="employee-info text-start">
              <p class="mb-2">
                <strong>ที่อยู่:</strong> {{ employee.address || '-' }}
              </p>
              <p class="mb-0">
                <strong>Phone:</strong> {{ employee.phone || '-' }}
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ระบบแบ่งหน้า -->
    <nav v-if="totalPages > 1" class="mt-4">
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
  </div>
</template>

<script>
import { ref, onMounted, computed } from "vue";

export default {
  name: "EmployeeList",
  setup() {
    const employees = ref([]);
    const loading = ref(true);
    const error = ref(null);

    // Pagination
    const currentPage = ref(1);
    const itemsPerPage = ref(6); // แสดง 6 cards ต่อหน้า

    // จัดรูปแบบรหัสพนักงาน (zerofill 8 หลัก)
    const formatEmpId = (id) => {
      return String(id).padStart(8, '0');
    };

    const totalPages = computed(() =>
      Math.ceil(employees.value.length / itemsPerPage.value)
    );

    const paginatedEmployees = computed(() => {
      const start = (currentPage.value - 1) * itemsPerPage.value;
      return employees.value.slice(start, start + itemsPerPage.value);
    });

    const goToPage = (page) => {
      currentPage.value = page;
    };

    const nextPage = () => {
      if (currentPage.value < totalPages.value) currentPage.value++;
    };

    const prevPage = () => {
      if (currentPage.value > 1) currentPage.value--;
    };

    // ✅ แก้ไข URL API (เปลี่ยนจาก api.php/emloyee.php)
    const fetchEmployees = async () => {
      try {
        const res = await fetch("http://localhost/final_67700660/api.php/emloyee.php");
        const data = await res.json();
        employees.value = data.success ? data.data : [];
        console.log("ข้อมูลพนักงาน:", employees.value);
      } catch (err) {
        error.value = err.message;
        console.error("เกิดข้อผิดพลาด:", err);
      } finally {
        loading.value = false;
      }
    };

    const handleImageError = (event) => {
      console.error("ไม่สามารถโหลดรูปภาพได้:", event.target.src);
      event.target.src = "https://via.placeholder.com/250?text=No+Image";
    };

    onMounted(fetchEmployees);

    return {
      employees,
      loading,
      error,
      currentPage,
      totalPages,
      paginatedEmployees,
      itemsPerPage,
      goToPage,
      nextPage,
      prevPage,
      handleImageError,
      formatEmpId
    };
  }
};
</script>

<style scoped>
.employee-card {
  border: 1px solid #e0e0e0;
  border-radius: 12px;
  transition: transform 0.2s, box-shadow 0.2s;
  overflow: hidden;
}

.employee-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
}

.employee-image-wrapper {
  display: flex;
  justify-content: center;
  align-items: center;
  height: 250px;
  background: #f8f9fa;
  border-radius: 8px;
  overflow: hidden;
}

.employee-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.employee-image-placeholder {
  display: flex;
  justify-content: center;
  align-items: center;
  width: 100%;
  height: 100%;
}

.employee-info {
  background: #f8f9fa;
  padding: 10px;
  border-radius: 8px;
}
</style>