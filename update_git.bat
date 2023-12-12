@echo off

:: 获取当前脚本的路径
@echo 开始执行 %~dp0


cd /d %~dp0
git add . 
git commit -m "提交;%time:~0,8%"
git push origin master


@echo 已执行完成 %~dp0

