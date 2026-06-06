<?php if (!isset($currentView)) $currentView = ''; ?>

<div class="w-64 bg-white dark:bg-[#2d2d2d] p-4 flex flex-col border-r border-gray-200 dark:border-gray-700 shadow-sm">
    <div class="mb-6">
        <?php if (isset($_SESSION['email'])): ?>
        <div class="flex items-center gap-3 mb-4">
            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-indigo-600 dark:from-purple-600 dark:to-purple-700 flex items-center justify-center text-white shadow-sm">
                <?php echo substr($_SESSION['email'], 0, 1); ?>
            </div>
            <div class="text-sm font-medium text-gray-800 dark:text-white">
                <div><?php echo $_SESSION['email']; ?></div>
            </div>
        </div>
        <?php endif; ?>
        <div class="relative">
            <div class="relative group">
                <input type="text" 
                       placeholder="Search tasks..." 
                       class="w-full bg-gray-50 dark:bg-gray-700 rounded-lg py-2.5 px-4 pl-10 text-sm 
                              text-gray-900 dark:text-white placeholder-gray-500 dark:placeholder-gray-400 
                              focus:outline-none focus:ring-2 focus:ring-blue-500/50
                              hover:bg-gray-100 dark:hover:bg-gray-600 focus:bg-white dark:focus:bg-gray-600
                              border border-gray-200 dark:border-gray-600
                              shadow-sm transition-all duration-200">
                <svg class="w-5 h-5 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 
                          group-hover:text-gray-500 dark:group-hover:text-gray-300 
                          group-focus-within:text-blue-400
                          transition-colors duration-200" 
                     fill="none" 
                     stroke="currentColor" 
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round" 
                          stroke-linejoin="round" 
                          stroke-width="2" 
                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </div>
        </div>
    </div>
    
    <nav class="flex-1">
        <ul class="space-y-2">
            <li>
                <a href="index.php" class="flex items-center gap-3 px-3 py-2 hover:bg-gray-100 dark:hover:bg-[#3d3d3d] rounded-md text-gray-800 dark:text-white transition-colors group <?php echo $currentView === 'myday' ? 'bg-gray-100 dark:bg-[#3d3d3d]' : ''; ?>">
                    <svg class="w-5 h-5 text-blue-500 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span>My Day</span>
                    <span class="sidebar-count ml-auto text-sm text-gray-500 dark:text-gray-400" data-section="myday"></span>
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center gap-3 px-3 py-2 hover:bg-gray-100 dark:hover:bg-[#3d3d3d] rounded-md text-gray-800 dark:text-white transition-colors group <?php echo $currentView === 'important' ? 'bg-gray-100 dark:bg-[#3d3d3d]' : ''; ?>">
                    <svg class="w-5 h-5 text-red-500 group-hover:text-red-600 dark:group-hover:text-red-400 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                    </svg>
                    <span>Important</span>
                    <span class="sidebar-count ml-auto text-sm text-gray-500 dark:text-gray-400" data-section="important"></span>
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center gap-3 px-3 py-2 hover:bg-gray-100 dark:hover:bg-[#3d3d3d] rounded-md text-gray-800 dark:text-white transition-colors group <?php echo $currentView === 'planned' ? 'bg-gray-100 dark:bg-[#3d3d3d]' : ''; ?>">
                    <svg class="w-5 h-5 text-blue-400 group-hover:text-blue-500 dark:group-hover:text-blue-300 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>Planned</span>
                    <span class="sidebar-count ml-auto text-sm text-gray-500 dark:text-gray-400" data-section="planned"></span>
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center gap-3 px-3 py-2 hover:bg-gray-100 dark:hover:bg-[#3d3d3d] rounded-md text-gray-800 dark:text-white transition-colors group <?php echo $currentView === 'things to buy' ? 'bg-gray-100 dark:bg-[#3d3d3d]' : ''; ?>">
                    <svg class="w-5 h-5 text-green-400 group-hover:text-green-500 dark:group-hover:text-green-300 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span>Things to buy</span>
                    <span class="sidebar-count ml-auto text-sm text-gray-500 dark:text-gray-400" data-section="things to buy"></span>
                </a>
            </li>
            <li>
                <a href="#" class="flex items-center gap-3 px-3 py-2 hover:bg-gray-100 dark:hover:bg-[#3d3d3d] rounded-md text-gray-800 dark:text-white transition-colors group <?php echo $currentView === 'tasks' ? 'bg-gray-100 dark:bg-[#3d3d3d]' : ''; ?>">
                    <svg class="w-5 h-5 text-purple-400 group-hover:text-purple-500 dark:group-hover:text-purple-300 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    <span>Tasks</span>
                    <span class="sidebar-count ml-auto text-sm text-gray-500 dark:text-gray-400" data-section="tasks"></span>
                </a>
            </li>
        </ul>
    </nav>

    <div class="mt-auto">
        <button class="flex items-center gap-2 px-3 py-2 w-full hover:bg-gray-100 dark:hover:bg-[#3d3d3d] rounded-md text-gray-800 dark:text-white transition-colors group">
            <i class="bi bi-plus-lg text-blue-500 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors"></i>
            <span>New list</span>
        </button>
    </div>
</div>